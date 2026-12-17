<?php

use App\Models\User;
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
    Socialite::fake('google', fn () => throw new RuntimeException('Provider details must not be shown'));

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('google_error', true);
    $response->assertSessionMissing('exception');
    $this->assertGuest();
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
