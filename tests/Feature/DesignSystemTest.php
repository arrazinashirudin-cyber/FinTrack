<?php

use App\Models\User;

test('guest pages render the FinTrack shell and theme boot script', function () {
    $response = $this->withSession(['locale' => 'en'])->get(route('login'));

    $response->assertOk();
    $response->assertSee('FinTrack', false);
    $response->assertSee('Your Money, Clearly.', false);
    $response->assertSee('fintrack-theme', false);
    $response->assertSee('Log in', false);
    $response->assertDontSee(route('transactions.index'), false);
});

test('authenticated pages render sidebar destinations and account actions', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('fintrack-theme', false);
    $response->assertSee(route('accounts.index'), false);
    $response->assertSee(route('transactions.index'), false);
    $response->assertSee(route('transfers.index'), false);
    $response->assertSee(route('categories.index'), false);
    $response->assertSee(route('profile.edit'), false);
    $response->assertSee(route('logout'), false);
    $response->assertSee(__('accounts.nav'), false);
    $response->assertSee('Transaksi', false);
    $response->assertSee('Kategori', false);
});
