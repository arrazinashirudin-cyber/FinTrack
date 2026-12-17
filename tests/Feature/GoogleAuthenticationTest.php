<?php

use App\Models\Category;
use App\Models\User;
use App\Observers\UserObserver;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

function fakeGoogleUser(array $attributes = []): GoogleUser
{
    return GoogleUser::fake(array_merge([
        'id' => 'google-user-123',
        'name' => 'Google Person',
        'email' => 'google@example.com',
        'avatar' => 'https://example.com/avatar.jpg',
        'email_verified' => true,
    ], $attributes));
}

function fakeGoogleQueryException(): QueryException
{
    $previousException = new PDOException('Sensitive driver details', 1062);
    $previousException->errorInfo = ['23000', 1062, 'Sensitive driver details'];

    return new QueryException(
        'mysql',
        'insert into users (email) values (?)',
        ['private-google-email@example.com'],
        $previousException,
    );
}

test('google redirect requests only identity scopes and uses session state', function () {
    config()->set('services.google', [
        'client_id' => 'test-client-id',
        'client_secret' => 'test-client-secret',
        'redirect' => 'http://localhost/auth/google/callback',
    ]);

    $response = $this->get('/auth/google');

    $response->assertRedirect();
    $query = [];
    parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

    expect($query['scope'])->toBe('openid profile email')
        ->and($query['state'])->not->toBeEmpty();

    expect(session('state'))->toBe($query['state']);
});

test('google redirect logs provider setup failures without changing the friendly response', function () {
    $loggedContext = null;
    Log::shouldReceive('error')
        ->once()
        ->withArgs(function (string $message, array $context) use (&$loggedContext): bool {
            $loggedContext = $context;

            return $message === 'Google OAuth flow failed.';
        });
    Socialite::shouldReceive('driver')
        ->once()
        ->with('google')
        ->andThrow(new RuntimeException('Private OAuth configuration details'));

    $response = $this->get('/auth/google');

    $response->assertRedirect(route('login'));
    $response->assertSessionMissing('google_oauth_link_user_id');
    $response->assertSessionHas('google_error', true);
    expect($loggedContext)->toBe([
        'stage' => 'oauth_redirect',
        'exception_class' => RuntimeException::class,
        'error_code' => 0,
    ]);
});

test('google callback registers a verified new user and creates default finance data', function () {
    Socialite::fake('google', fakeGoogleUser());

    $response = $this->get('/auth/google/callback');

    $user = User::query()->where('email', 'google@example.com')->firstOrFail();

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect($user->google_id)->toBe('google-user-123')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->avatar)->toBe('https://example.com/avatar.jpg')
        ->and($user->categories()->count())->toBe(8)
        ->and($user->accounts()->count())->toBe(1);
});

test('linked google user can sign in without creating another account', function () {
    $user = User::factory()->create(['email' => 'google@example.com']);
    $user->google_id = 'google-user-123';
    $user->save();
    Socialite::fake('google', fakeGoogleUser());

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect(User::query()->count())->toBe(1);
});

test('verified google email links to an existing account without changing its credentials or profile', function () {
    $user = User::factory()->create([
        'name' => 'Existing FinTrack User',
        'email' => 'google@example.com',
        'photo' => 'uploads/profile/local-photo.jpg',
    ]);
    $originalPassword = $user->password;
    $originalVerifiedAt = $user->email_verified_at;
    Socialite::fake('google', fakeGoogleUser());

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    $user->refresh();
    expect($user->google_id)->toBe('google-user-123')
        ->and($user->name)->toBe('Existing FinTrack User')
        ->and($user->password)->toBe($originalPassword)
        ->and($user->email_verified_at->equalTo($originalVerifiedAt))->toBeTrue()
        ->and($user->photo)->toBe('uploads/profile/local-photo.jpg')
        ->and(User::query()->count())->toBe(1);
});

test('google callback rejects an email that is not verified', function () {
    Socialite::fake('google', fakeGoogleUser(['email_verified' => false]));

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('google_error', true);
    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

test('google callback failure returns a friendly login message', function () {
    $loggedContext = null;
    Log::shouldReceive('error')
        ->once()
        ->withArgs(function (string $message, array $context) use (&$loggedContext): bool {
            $loggedContext = $context;

            return $message === 'Google OAuth flow failed.';
        });
    Socialite::fake('google', fn () => throw new RuntimeException('Provider details must not be shown'));

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('google_error', true);
    $response->assertSessionMissing('exception');
    $this->assertGuest();
    expect($loggedContext)->toBe([
        'stage' => 'google_profile_retrieval',
        'exception_class' => RuntimeException::class,
        'error_code' => 0,
    ]);
});

test('google profile response failures log status and error code without sensitive data', function () {
    $loggedContext = null;
    Log::shouldReceive('error')
        ->once()
        ->withArgs(function (string $message, array $context) use (&$loggedContext): bool {
            $loggedContext = $context;

            return $message === 'Google OAuth flow failed.';
        });
    $exception = new ServerException(
        'private-access-token private-profile@example.com',
        new GuzzleRequest('GET', 'https://google.example/userinfo?access_token=private-access-token', [
            'Authorization' => 'Bearer private-access-token',
            'X-Client-Secret' => 'private-client-secret',
        ]),
        new GuzzleResponse(503, [], 'private-refresh-token private-profile@example.com private-profile-response-body'),
    );
    Socialite::fake('google', fn () => throw $exception);

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('login'));
    expect($loggedContext)->toBe([
        'stage' => 'google_profile_retrieval',
        'exception_class' => ServerException::class,
        'error_code' => 503,
        'http_status' => 503,
    ]);
    $serializedContext = json_encode($loggedContext);
    expect($serializedContext)
        ->not->toContain('private-access-token')
        ->not->toContain('private-refresh-token')
        ->not->toContain('private-client-secret')
        ->not->toContain('private-profile@example.com')
        ->not->toContain('private-profile-response-body')
        ->not->toContain('Authorization')
        ->not->toContain('userinfo');
});

test('google connection failures log generic cURL details without sensitive data', function () {
    $loggedContext = null;
    Log::shouldReceive('error')
        ->once()
        ->withArgs(function (string $message, array $context) use (&$loggedContext): bool {
            $loggedContext = $context;

            return $message === 'Google OAuth flow failed.';
        });
    $exception = new ConnectException(
        'cURL error 6: private-access-token private-profile@example.com',
        new GuzzleRequest('GET', 'https://google.example/userinfo?access_token=private-access-token', [
            'Authorization' => 'Bearer private-access-token',
            'X-Client-Secret' => 'private-client-secret',
        ]),
    );
    Socialite::fake('google', fn () => throw $exception);

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('login'));
    expect($loggedContext['stage'])->toBe('google_profile_retrieval')
        ->and($loggedContext['exception_class'])->toBe(ConnectException::class)
        ->and($loggedContext['error_code'])->toBe(0)
        ->and($loggedContext['curl_errno'])->toBe(6)
        ->and($loggedContext['curl_error'])->toBeString()->not->toBeEmpty();
    $serializedContext = json_encode($loggedContext);
    expect($serializedContext)
        ->not->toContain('private-access-token')
        ->not->toContain('private-client-secret')
        ->not->toContain('private-profile@example.com')
        ->not->toContain('Authorization')
        ->not->toContain('userinfo');
});

test('google callback logs only database codes when persistence fails', function () {
    $loggedContext = null;
    Log::shouldReceive('error')
        ->once()
        ->withArgs(function (string $message, array $context) use (&$loggedContext): bool {
            $loggedContext = $context;

            return $message === 'Google OAuth flow failed.';
        });
    Socialite::fake('google', fakeGoogleUser());
    DB::shouldReceive('transaction')->once()->andThrow(fakeGoogleQueryException());

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('google_error', true);
    $this->assertGuest();
    expect($loggedContext)->toBe([
        'stage' => 'database_transaction',
        'exception_class' => QueryException::class,
        'sqlstate' => '23000',
        'database_code' => 1062,
    ]);
    expect(json_encode($loggedContext))->not->toContain('private-google-email@example.com');
});

test('user observer identifies category creation failures without logging query details', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $categories = Mockery::mock(HasMany::class);
    $categories->shouldReceive('get')->once()->with(['type', 'name'])->andReturn(collect());
    $categories->shouldReceive('createMany')->once()->andThrow(fakeGoogleQueryException());
    $user->shouldReceive('categories')->twice()->andReturn($categories);

    $loggedContext = null;
    Log::shouldReceive('error')
        ->once()
        ->withArgs(function (string $message, array $context) use (&$loggedContext): bool {
            $loggedContext = $context;

            return $message === 'User creation observer failed.';
        });

    expect(fn () => (new UserObserver)->created($user))->toThrow(QueryException::class);

    expect($loggedContext)->toBe([
        'stage' => 'user_observer.default_categories',
        'exception_class' => QueryException::class,
        'sqlstate' => '23000',
        'database_code' => 1062,
    ]);
    expect(json_encode($loggedContext))->not->toContain('private-google-email@example.com');
});

test('user observer identifies cash account creation failures', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $categories = Mockery::mock(HasMany::class);
    $existingCategories = collect(UserObserver::defaultCategories())
        ->map(fn (array $attributes): Category => new Category($attributes));
    $categories->shouldReceive('get')->once()->with(['type', 'name'])->andReturn($existingCategories);
    $user->shouldReceive('categories')->once()->andReturn($categories);

    $accounts = Mockery::mock(HasMany::class);
    $accounts->shouldReceive('orderBy')->once()->with('id')->andReturnSelf();
    $accounts->shouldReceive('first')->once()->andReturnNull();
    $accounts->shouldReceive('create')->once()->andThrow(fakeGoogleQueryException());
    $user->shouldReceive('accounts')->twice()->andReturn($accounts);

    $transactions = Mockery::mock(HasMany::class);
    $transactions->shouldReceive('min')->once()->with('transaction_date')->andReturnNull();
    $user->shouldReceive('transactions')->once()->andReturn($transactions);

    $loggedContext = null;
    Log::shouldReceive('error')
        ->once()
        ->withArgs(function (string $message, array $context) use (&$loggedContext): bool {
            $loggedContext = $context;

            return $message === 'User creation observer failed.';
        });

    expect(fn () => (new UserObserver)->created($user))->toThrow(QueryException::class);

    expect($loggedContext)->toBe([
        'stage' => 'user_observer.default_cash_account',
        'exception_class' => QueryException::class,
        'sqlstate' => '23000',
        'database_code' => 1062,
    ]);
});

test('google callback regenerates the session after login', function () {
    Socialite::fake('google', fakeGoogleUser());
    $this->get('/auth/google');
    $previousSessionId = session()->getId();

    $this->get('/auth/google/callback');

    expect(session()->getId())->not->toBe($previousSessionId);
});

test('an authenticated user can connect google from profile settings', function () {
    $user = User::factory()->create(['email' => 'fintrack@example.com']);
    $originalPassword = $user->password;
    Socialite::fake('google', fakeGoogleUser(['email' => 'different-google@example.com']));

    $this->actingAs($user)->get('/auth/google')->assertRedirect('https://socialite.fake/google/authorize');
    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('profile.edit'));
    $response->assertSessionHas('google_linked', true);
    expect($user->fresh()->google_id)->toBe('google-user-123')
        ->and($user->fresh()->password)->toBe($originalPassword)
        ->and(User::query()->count())->toBe(1);
});

test('google identity already linked to another user cannot be attached twice', function () {
    $owner = User::factory()->create(['email' => 'owner@example.com']);
    $owner->google_id = 'google-user-123';
    $owner->save();
    $otherUser = User::factory()->create(['email' => 'other@example.com']);
    Socialite::fake('google', fakeGoogleUser(['email' => 'other@example.com']));

    $response = $this->actingAs($otherUser)->get('/auth/google');
    $response->assertRedirect('https://socialite.fake/google/authorize');
    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('profile.edit'));
    $response->assertSessionHas('google_link_error', true);
    expect($otherUser->fresh()->google_id)->toBeNull()
        ->and(User::query()->count())->toBe(2);
});

test('google callback rejects malformed email and missing or non-string provider identifiers', function (array $attributes) {
    Socialite::fake('google', fakeGoogleUser($attributes));

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('google_error', true);
    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
})->with([
    'invalid email' => [['email' => 'not-an-email']],
    'empty google id' => [['id' => '']],
    'non-string google id' => [['id' => 12345]],
]);

test('user cancellation of google oauth does not create or authenticate an account', function () {
    Socialite::fake('google', fakeGoogleUser());

    $response = $this->get('/auth/google/callback?error=access_denied');

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('google_error', true);
    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});
