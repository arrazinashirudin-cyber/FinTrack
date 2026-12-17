<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('verified google-only users can request a reset and create a local password for account deletion', function () {
    Notification::fake();

    $user = User::factory()->create(['password' => Str::random(64)]);
    $user->google_id = 'google-only-user';
    $user->save();
    $originalRememberToken = $user->remember_token;

    $request = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
    $request->assertRedirect('/forgot-password')->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user, $originalRememberToken) {
        $newPassword = 'New-local-password-2026!';
        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $user->refresh();
        expect(Hash::check($newPassword, $user->password))->toBeTrue()
            ->and(Hash::isHashed($user->password))->toBeTrue()
            ->and($user->remember_token)->not->toBe($originalRememberToken);

        // The reset token is one-time, and the new local password is now sufficient for deletion.
        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'Another-local-password-2026!',
            'password_confirmation' => 'Another-local-password-2026!',
        ])->assertSessionHasErrors('email');

        $this->actingAs($user)->delete('/profile', ['password' => $newPassword])->assertRedirect('/');
        $this->assertGuest();
        expect($user->fresh())->toBeNull();

        return true;
    });
});

test('password reset request response does not reveal whether an email is registered', function () {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
    $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'unknown@example.com']);

    $known->assertRedirect('/forgot-password')->assertSessionHas('status', __('passwords.request_accepted'));
    $unknown->assertRedirect('/forgot-password')->assertSessionHas('status', __('passwords.request_accepted'));
    Notification::assertSentTo($user, ResetPassword::class);
});

test('password reset remains available to existing unverified email accounts', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHas('status', __('passwords.request_accepted'));

    Notification::assertSentTo($user, ResetPassword::class);
});

test('expired password reset token is rejected', function () {
    Notification::fake();
    config()->set('auth.passwords.users.expire', 1);
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $this->travel(61)->seconds();
        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'New-local-password-2026!',
            'password_confirmation' => 'New-local-password-2026!',
        ])->assertSessionHasErrors('email');

        expect(Hash::check('password', $user->fresh()->password))->toBeTrue();

        return true;
    });
});

test('invalid password reset token is rejected without changing the password', function () {
    $user = User::factory()->create();

    $this->post('/reset-password', [
        'token' => 'invalid-reset-token',
        'email' => $user->email,
        'password' => 'New-local-password-2026!',
        'password_confirmation' => 'New-local-password-2026!',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
