<?php

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Rupiah;

test('guests are redirected to login from budgets', function () {
    $this->get(route('budgets.index'))->assertRedirect(route('login'));
});

test('a user can create, view, update, and delete an expense budget', function () {
    $user = User::factory()->create();
    $food = $user->categories()->where('name', 'Makanan')->first();

    $created = $this->actingAs($user)->post(route('budgets.store'), [
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '250000.50',
    ]);

    $budget = Budget::query()->where('user_id', $user->id)->first();
    expect($budget)->not->toBeNull();

    $created->assertRedirect(route('budgets.index', ['year' => 2026, 'month' => 12]));

    $this->actingAs($user)
        ->get(route('budgets.index', ['year' => 2026, 'month' => 12]))
        ->assertOk()
        ->assertSee('Makanan', false)
        ->assertSee(Rupiah::format('250000.50'), false)
        ->assertSee(__('budgets.statuses.safe'), false);

    $this->actingAs($user)
        ->get(route('budgets.show', $budget))
        ->assertOk()
        ->assertSee(__('budgets.no_transactions'), false);

    $transport = $user->categories()->where('name', 'Transportasi')->first();

    $this->actingAs($user)
        ->put(route('budgets.update', $budget), [
            'category_id' => $transport->id,
            'year' => 2026,
            'month' => 11,
            'amount' => '80000',
        ])
        ->assertRedirect(route('budgets.show', $budget));

    $budget->refresh();
    expect($budget->category_id)->toBe($transport->id)
        ->and($budget->month)->toBe(11)
        ->and($budget->amount)->toBe('80000.00');

    $this->actingAs($user)
        ->delete(route('budgets.destroy', $budget))
        ->assertRedirect(route('budgets.index', ['year' => 2026, 'month' => 11]));

    $this->assertDatabaseMissing('budgets', ['id' => $budget->id]);
});

test('a category can have only one budget in the same period', function () {
    $user = User::factory()->create();
    $food = $user->categories()->where('name', 'Makanan')->first();

    Budget::factory()->for($user)->create([
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '100000.00',
    ]);

    $this->actingAs($user)->post(route('budgets.store'), [
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '50000',
    ])->assertSessionHasErrors([
        'category_id' => __('budgets.validation.duplicate'),
    ]);

    $this->actingAs($user)->post(route('budgets.store'), [
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 11,
        'amount' => '50000',
    ])->assertRedirect();

    expect(Budget::query()->where('user_id', $user->id)->count())->toBe(2);
});

test('budget validation rejects income categories, other users, and invalid amounts', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $income = $user->categories()->where('type', 'income')->first();
    $food = $user->categories()->where('name', 'Makanan')->first();

    $this->actingAs($user)->post(route('budgets.store'), [
        'category_id' => $income->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '10000',
    ])->assertSessionHasErrors('category_id');

    $this->actingAs($user)->post(route('budgets.store'), [
        'category_id' => $other->categories()->where('type', 'expense')->first()->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '10000',
    ])->assertSessionHasErrors('category_id');

    $this->actingAs($user)->post(route('budgets.store'), [
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 13,
        'amount' => '10.555',
    ])->assertSessionHasErrors(['month', 'amount']);

    $this->assertDatabaseCount('budgets', 0);
});

test('another user cannot view or change a budget', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $budget = Budget::factory()->for($owner)->create();

    $this->actingAs($other)->get(route('budgets.show', $budget))->assertNotFound();
    $this->actingAs($other)->get(route('budgets.edit', $budget))->assertNotFound();
    $this->actingAs($other)->put(route('budgets.update', $budget), [
        'category_id' => $other->categories()->where('type', 'expense')->first()->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '10',
    ])->assertNotFound();
    $this->actingAs($other)->delete(route('budgets.destroy', $budget))->assertNotFound();

    $this->assertDatabaseHas('budgets', ['id' => $budget->id, 'amount' => '100000.00']);
});

test('budget usage counts only expense transactions in the category and month', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update(['opening_balance_date' => '2026-12-10']);
    $bank = $user->accounts()->create([
        'name' => 'Bank Anggaran',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $food = $user->categories()->where('name', 'Makanan')->first();
    $transport = $user->categories()->where('name', 'Transportasi')->first();
    $salary = $user->categories()->where('name', 'Gaji')->first();

    $budget = Budget::factory()->for($user)->create([
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '100000.00',
    ]);

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => $food->id,
        'amount' => '40000.25',
        'title' => 'Makan di anggaran',
        'transaction_date' => '2026-12-10',
    ])->assertRedirect();

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $salary->id,
        'amount' => '900000.00',
        'transaction_date' => '2026-12-05',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $food->id,
        'amount' => '12000.00',
        'title' => 'Sebelum saldo awal',
        'transaction_date' => '2026-12-09',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $food->id,
        'amount' => '5000.25',
        'title' => 'Belanja rekening lain',
        'transaction_date' => '2026-12-08',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $food->id,
        'amount' => '15000.00',
        'transaction_date' => '2026-11-30',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $transport->id,
        'amount' => '7000.00',
        'transaction_date' => '2026-12-08',
    ]);
    Transaction::factory()->for($other)->create([
        'category_id' => $other->categories()->where('name', 'Makanan')->first()->id,
        'amount' => '888888.00',
        'transaction_date' => '2026-12-08',
    ]);
    $user->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '123456.78',
        'title' => 'Pindah anggaran',
        'transfer_date' => '2026-12-06',
    ]);

    $response = $this->actingAs($user)->get(route('budgets.show', $budget));

    $response->assertOk();
    $response->assertViewHas('usage', fn (array $usage): bool => $usage['spent'] === '45000.50'
        && $usage['remaining'] === '54999.50'
        && $usage['status'] === 'safe'
        && $usage['warning'] === null);
    $response->assertSee('Makan di anggaran', false);
    $response->assertSee('Belanja rekening lain', false);
    $response->assertDontSee('Sebelum saldo awal', false);
    $response->assertDontSee('Pindah anggaran', false);
    $response->assertDontSee(Rupiah::format('900000.00'), false);
    $response->assertDontSee(Rupiah::format('15000.00'), false);
    $response->assertDontSee(Rupiah::format('12000.00'), false);
    $response->assertDontSee(Rupiah::format('888888.00'), false);
    $response->assertDontSee(Rupiah::format('123456.78'), false);
});

test('editing or deleting a transaction updates budget usage', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update(['opening_balance_date' => '2026-12-01']);
    $food = $user->categories()->where('name', 'Makanan')->first();
    $transport = $user->categories()->where('name', 'Transportasi')->first();
    $budget = Budget::factory()->for($user)->create([
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '100.00',
    ]);

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => $food->id,
        'amount' => '40',
        'transaction_date' => '2026-12-10',
    ])->assertRedirect();

    $transaction = $user->transactions()->first();

    $this->actingAs($user)->put(route('transactions.update', $transaction), [
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => $food->id,
        'amount' => '80',
        'transaction_date' => '2026-12-10',
    ])->assertRedirect();

    $this->actingAs($user)
        ->get(route('budgets.show', $budget))
        ->assertViewHas('usage', fn (array $usage): bool => $usage['spent'] === '80.00' && $usage['status'] === 'near' && $usage['warning'] === '80');

    $this->actingAs($user)->put(route('transactions.update', $transaction), [
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => $transport->id,
        'amount' => '80',
        'transaction_date' => '2026-12-10',
    ])->assertRedirect();

    $this->actingAs($user)
        ->get(route('budgets.show', $budget))
        ->assertViewHas('usage', fn (array $usage): bool => $usage['spent'] === '0.00' && $usage['status'] === 'safe' && $usage['warning'] === null);

    $this->actingAs($user)->put(route('transactions.update', $transaction), [
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => $food->id,
        'amount' => '100',
        'transaction_date' => '2026-12-10',
    ])->assertRedirect();

    $this->actingAs($user)->delete(route('transactions.destroy', $transaction))->assertRedirect();

    $this->actingAs($user)
        ->get(route('budgets.show', $budget))
        ->assertViewHas('usage', fn (array $usage): bool => $usage['spent'] === '0.00');
});

test('budget status changes at 50, 80, and 100 percent', function (string $spent, string $status, ?string $warning) {
    $user = User::factory()->create();
    $user->accounts()->first()->update(['opening_balance_date' => '2026-12-01']);
    $food = $user->categories()->where('name', 'Makanan')->first();
    $budget = Budget::factory()->for($user)->create([
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '100.00',
    ]);

    if ($spent !== '0.00') {
        Transaction::factory()->for($user)->create([
            'category_id' => $food->id,
            'amount' => $spent,
            'transaction_date' => '2026-12-02',
        ]);
    }

    $this->actingAs($user)
        ->get(route('budgets.show', $budget))
        ->assertViewHas('usage', fn (array $usage): bool => $usage['status'] === $status && $usage['warning'] === $warning)
        ->assertSee($warning ? __('budgets.warnings.'.$warning) : __('budgets.statuses.safe'), false);
})->with([
    'below half' => ['49.00', 'safe', null],
    'half' => ['50.00', 'safe', '50'],
    'near limit' => ['80.00', 'near', '80'],
    'at limit' => ['100.00', 'over', '100'],
    'above limit' => ['150.00', 'over', '100'],
]);

test('budget index filters by category and search and lists earlier months as history', function () {
    $user = User::factory()->create();
    $food = $user->categories()->where('name', 'Makanan')->first();
    $transport = $user->categories()->where('name', 'Transportasi')->first();

    Budget::factory()->for($user)->create([
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '100.00',
    ]);
    Budget::factory()->for($user)->create([
        'category_id' => $transport->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '200.00',
    ]);
    $previous = Budget::factory()->for($user)->create([
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 11,
        'amount' => '300.00',
    ]);

    $search = $this->actingAs($user)->get(route('budgets.index', [
        'year' => 2026,
        'month' => 12,
        'q' => 'Trans',
    ]));
    $search->assertOk();
    $search->assertSee('Transportasi', false);
    expect(collect($search->viewData('rows')))->toHaveCount(1)
        ->and(collect($search->viewData('rows'))->first()['budget']->category->name)->toBe('Transportasi')
        ->and(collect($search->viewData('historyRows')))->toHaveCount(0);

    $filtered = $this->actingAs($user)->get(route('budgets.index', [
        'year' => 2026,
        'month' => 12,
        'category_id' => $food->id,
    ]));
    $filtered->assertOk();
    expect(collect($filtered->viewData('rows')))->toHaveCount(1)
        ->and(collect($filtered->viewData('historyRows')))->toHaveCount(1)
        ->and($filtered->viewData('historyRows')[0]['budget']->is($previous))->toBeTrue();
    $filtered->assertSee(Rupiah::format('300.00'), false);

    $this->actingAs($user)->get(route('budgets.index', [
        'year' => 2026,
        'month' => 12,
        'category_id' => User::factory()->create()->categories()->where('type', 'expense')->first()->id,
    ]))->assertSessionHasErrors('category_id');
});

test('budgets render english copy', function () {
    app()->setLocale('en');
    $user = User::factory()->create();
    $user->update(['locale' => 'en']);

    $this->actingAs($user)
        ->get(route('budgets.index', ['year' => 2026, 'month' => 12]))
        ->assertOk()
        ->assertSee('Budgets', false)
        ->assertSee('December 2026', false)
        ->assertSee('No budgets in this period.', false);
});

test('a category used by a budget cannot be deleted', function () {
    $user = User::factory()->create();
    $food = $user->categories()->where('name', 'Makanan')->first();
    Budget::factory()->for($user)->create(['category_id' => $food->id]);

    $this->actingAs($user)
        ->delete(route('categories.destroy', $food))
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('error', __('budgets.category_in_use'));

    $this->assertDatabaseHas('categories', ['id' => $food->id]);
});
