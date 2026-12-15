<?php

use App\Models\Category;
use App\Models\User;

test('allows an authenticated user to list categories', function () {
    $user = User::factory()->create();

    expect($user->can('viewAny', Category::class))->toBeTrue();
});

test('allows an authenticated user to create categories', function () {
    $user = User::factory()->create();

    expect($user->can('create', Category::class))->toBeTrue();
});

test('allows the owner to update a category', function () {
    $user = User::factory()->create();
    $category = $user->categories()->first();

    expect($user->can('update', $category))->toBeTrue();
});

test('allows the owner to delete a category', function () {
    $user = User::factory()->create();
    $category = $user->categories()->first();

    expect($user->can('delete', $category))->toBeTrue();
});

test('denies another user from updating a category', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $category = $owner->categories()->first();

    expect($other->can('update', $category))->toBeFalse();
});

test('denies another user from deleting a category', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $category = $owner->categories()->first();

    expect($other->can('delete', $category))->toBeFalse();
});
