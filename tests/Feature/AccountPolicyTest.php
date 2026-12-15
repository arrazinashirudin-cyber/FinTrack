<?php

use App\Models\Account;
use App\Models\User;

test('allows an authenticated user to list and create accounts', function () {
    $user = User::factory()->create();

    expect($user->can('viewAny', Account::class))->toBeTrue()
        ->and($user->can('create', Account::class))->toBeTrue();
});

test('allows the owner to view and update an account', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();

    expect($user->can('view', $account))->toBeTrue()
        ->and($user->can('update', $account))->toBeTrue();
});

test('denies another user from viewing or updating an account', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $account = $owner->accounts()->first();

    expect($other->can('view', $account))->toBeFalse()
        ->and($other->can('update', $account))->toBeFalse();
});
