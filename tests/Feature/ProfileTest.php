<?php

use App\Models\Account;
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();
    $previousCsrfToken = session()->token();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
    expect(session()->token())->not->toBe($previousCsrfToken);
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('a google-only account cannot be deleted using the existing login session alone', function () {
    $user = User::factory()->create(['password' => Str::random(64)]);
    $user->google_id = 'google-user-123';
    $user->save();

    $this->actingAs($user)->delete('/profile')
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh())->not->toBeNull();
});

test('missing and empty deletion passwords are rejected', function (array $payload) {
    $user = User::factory()->create();

    $this->actingAs($user)->delete('/profile', $payload)
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh())->not->toBeNull();
})->with([
    'missing' => [[]],
    'empty' => [['password' => '']],
    'null' => [['password' => null]],
]);

test('a linked account can still be deleted with its password', function () {
    $user = User::factory()->create();
    $user->google_id = 'google-user-123';
    $user->save();

    $response = $this->actingAs($user)->delete('/profile', ['password' => 'password']);

    $response->assertRedirect('/');
    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

test('failed account deletion preserves the account, authenticated session, and profile photo', function () {
    $photo = 'uploads/profile/'.Str::uuid().'.jpg';
    File::ensureDirectoryExists(public_path('uploads/profile'));
    File::put(public_path($photo), 'profile photo');
    $user = User::factory()->create(['photo' => $photo]);

    User::deleting(function () {
        throw new RuntimeException('Simulated deletion failure.');
    });

    $this->actingAs($user)->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/profile')
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh())->not->toBeNull()
        ->and(File::exists(public_path($photo)))->toBeTrue()
        ->and(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('account deletion removes only the users finance records and profile photo in one operation', function () {
    $photoName = Str::uuid().'.jpg';
    $photo = 'uploads/profile/'.$photoName;
    File::ensureDirectoryExists(public_path('uploads/profile'));
    File::put(public_path($photo), 'profile photo');

    $user = User::factory()->create(['photo' => $photo]);
    $user->google_id = 'google-user-123';
    $user->save();
    $other = User::factory()->create();

    $expense = $user->categories()->where('type', 'expense')->firstOrFail();
    $otherExpense = $other->categories()->where('type', 'expense')->firstOrFail();
    Transaction::factory()->for($user)->create(['category_id' => $expense->id]);
    Transaction::factory()->for($other)->create(['category_id' => $otherExpense->id]);
    Budget::factory()->for($user)->create(['category_id' => $expense->id]);
    Budget::factory()->for($other)->create(['category_id' => $otherExpense->id]);

    $toAccount = Account::factory()->for($user)->create();
    $otherToAccount = Account::factory()->for($other)->create();
    $user->transfers()->create([
        'from_account_id' => $user->accounts()->firstOrFail()->id,
        'to_account_id' => $toAccount->id,
        'amount' => '12.50',
        'title' => 'Internal transfer',
        'transfer_date' => '2026-12-01',
    ]);
    $other->transfers()->create([
        'from_account_id' => $other->accounts()->firstOrFail()->id,
        'to_account_id' => $otherToAccount->id,
        'amount' => '8.00',
        'title' => 'Other users transfer',
        'transfer_date' => '2026-12-02',
    ]);

    $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

    expect($user->fresh())->toBeNull()
        ->and(File::exists(public_path($photo)))->toBeFalse()
        ->and(Transaction::query()->where('user_id', $user->id)->count())->toBe(0)
        ->and(Budget::query()->where('user_id', $user->id)->count())->toBe(0)
        ->and($user->transfers()->count())->toBe(0)
        ->and($user->accounts()->count())->toBe(0)
        ->and($user->categories()->count())->toBe(0)
        ->and(Transaction::query()->where('user_id', $other->id)->count())->toBe(1)
        ->and(Budget::query()->where('user_id', $other->id)->count())->toBe(1)
        ->and($other->transfers()->count())->toBe(1)
        ->and($other->accounts()->count())->toBe(2)
        ->and($other->categories()->count())->toBe(8);
});
