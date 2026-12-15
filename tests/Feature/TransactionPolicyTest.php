<?php

use App\Models\Transaction;
use App\Models\User;

test('allows an authenticated user to list transactions', function () {
    $user = User::factory()->create();

    expect($user->can('viewAny', Transaction::class))->toBeTrue();
});

test('allows an authenticated user to create transactions', function () {
    $user = User::factory()->create();

    expect($user->can('create', Transaction::class))->toBeTrue();
});

test('allows the owner to update a transaction', function () {
    $user = User::factory()->create();
    $transaction = Transaction::factory()->for($user)->create();

    expect($user->can('update', $transaction))->toBeTrue();
});

test('allows the owner to delete a transaction', function () {
    $user = User::factory()->create();
    $transaction = Transaction::factory()->for($user)->create();

    expect($user->can('delete', $transaction))->toBeTrue();
});

test('denies another user from updating a transaction', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $transaction = Transaction::factory()->for($owner)->create();

    expect($other->can('update', $transaction))->toBeFalse();
});

test('denies another user from deleting a transaction', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $transaction = Transaction::factory()->for($owner)->create();

    expect($other->can('delete', $transaction))->toBeFalse();
});
