<?php

use App\Models\Transaction;
use App\Models\User;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;

afterEach(function () {
    CarbonImmutable::setTestNow();
    $this->travelBack();
});

test('guests are redirected to login from analytics', function () {
    $this->get(route('analytics.index'))->assertRedirect(route('login'));
});

test('analytics totals exclude transfers, other users, and activity before the opening date', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $other = User::factory()->create();

    $cash = $user->accounts()->first();
    $cash->update([
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $bank = $user->accounts()->create([
        'name' => 'Bank Analitik',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $early = $user->accounts()->create([
        'name' => 'Sebelum Buka',
        'type' => 'other',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-12-20',
    ]);
    $archived = $user->accounts()->create([
        'name' => 'Dompet Arsip',
        'type' => 'ewallet',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    $salary = $user->categories()->where('type', 'income')->where('name', 'Gaji')->first();
    $bonus = $user->categories()->where('type', 'income')->where('name', 'Bonus')->first();
    $food = $user->categories()->where('type', 'expense')->where('name', 'Makanan')->first();
    $transport = $user->categories()->where('type', 'expense')->where('name', 'Transportasi')->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $salary->id,
        'amount' => '150000.75',
        'transaction_date' => '2026-12-15',
        'description' => 'Gaji Desember',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $bonus->id,
        'amount' => '10000.00',
        'transaction_date' => '2026-12-16',
        'description' => 'Bonus Desember',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $food->id,
        'amount' => '40000.25',
        'transaction_date' => '2026-12-15',
        'description' => 'Makan Desember',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $transport->id,
        'amount' => '10.00',
        'transaction_date' => '2026-12-15',
        'description' => 'Transport Desember',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $early->id,
        'category_id' => $salary->id,
        'amount' => '777000.11',
        'transaction_date' => '2026-12-15',
        'description' => 'Sebelum saldo awal',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $archived->id,
        'category_id' => $food->id,
        'amount' => '333.33',
        'transaction_date' => '2026-12-15',
        'description' => 'Belanja arsip',
    ]);
    $archived->update(['archived_at' => now()]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $salary->id,
        'amount' => '25000.00',
        'transaction_date' => '2026-11-10',
        'description' => 'Gaji November',
    ]);
    Transaction::factory()->for($other)->create([
        'category_id' => $other->categories()->where('type', 'income')->first()->id,
        'amount' => '9999999.00',
        'transaction_date' => '2026-12-15',
        'description' => 'Pemasukan orang lain',
    ]);

    $user->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '123456.78',
        'title' => 'Pindah analitik',
        'transfer_date' => '2026-12-15',
    ]);

    $response = $this->actingAs($user)->get(route('analytics.index'));

    $response->assertOk();
    $response->assertViewHas('income', '160000.75');
    $response->assertViewHas('expense', '40343.58');
    $response->assertViewHas('net', '119657.17');
    $response->assertViewHas('previousIncome', '25000.00');
    $response->assertViewHas('previousExpense', '0.00');
    $response->assertViewHas('previousNet', '25000.00');
    $response->assertSee('Gaji', false);
    $response->assertSee('Bonus', false);
    $response->assertSee('Makanan', false);
    $response->assertSee('Transportasi', false);
    $response->assertSee('Bank Analitik', false);
    $response->assertSee(__('analytics.insights.top_income', [
        'name' => 'Gaji',
        'amount' => Rupiah::format('150000.75'),
    ]), false);
    $response->assertSee(__('analytics.insights.top_expense', [
        'name' => 'Makanan',
        'amount' => Rupiah::format('40333.58'),
    ]), false);
    $response->assertSee(__('analytics.insights.top_account', [
        'name' => 'Kas',
        'amount' => Rupiah::format('40000.25'),
    ]), false);
    $response->assertSee('15 Des', false);
    $response->assertDontSee('Pindah analitik', false);
    $response->assertDontSee(Rupiah::format('123456.78'), false);
    $response->assertDontSee(Rupiah::format('777000.11'), false);
    $response->assertDontSee(Rupiah::format('9999999.00'), false);
    $response->assertDontSee('Pemasukan orang lain', false);

    $names = collect($response->viewData('accountRows'))->pluck('name');
    expect($names)->toContain('Kas')
        ->and($names)->toContain('Bank Analitik')
        ->and($names)->not->toContain('Dompet Arsip');
});

test('analytics last month compares the previous calendar month and ignores the current month', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update(['opening_balance_date' => '2026-01-01']);
    $income = $user->categories()->where('type', 'income')->first();
    $expense = $user->categories()->where('type', 'expense')->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '80.50',
        'transaction_date' => '2026-11-15',
        'description' => 'Gaji November',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'amount' => '30.25',
        'transaction_date' => '2026-10-02',
        'description' => 'Belanja Oktober',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '500000.00',
        'transaction_date' => '2026-12-01',
        'description' => 'Gaji Desember',
    ]);

    $response = $this->actingAs($user)->get(route('analytics.index', ['period' => 'last_month']));

    $response->assertOk();
    $response->assertViewHas('income', '80.50');
    $response->assertViewHas('expense', '0.00');
    $response->assertViewHas('net', '80.50');
    $response->assertViewHas('previousIncome', '0.00');
    $response->assertViewHas('previousExpense', '30.25');
    $response->assertViewHas('previousNet', '-30.25');
    $response->assertSee(Rupiah::format('80.50'), false);
    $response->assertSee(Rupiah::format('30.25'), false);
    $response->assertDontSee(Rupiah::format('500000.00'), false);
});

test('analytics account and category filters limit the aggregates', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update(['opening_balance_date' => '2026-01-01', 'name' => 'Kas Filter']);
    $bank = $user->accounts()->create([
        'name' => 'Bank Filter',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $salary = $user->categories()->where('name', 'Gaji')->first();
    $food = $user->categories()->where('name', 'Makanan')->first();
    $transport = $user->categories()->where('name', 'Transportasi')->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $salary->id,
        'amount' => '200.00',
        'transaction_date' => '2026-12-02',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $food->id,
        'amount' => '50.00',
        'transaction_date' => '2026-12-03',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $transport->id,
        'amount' => '15.00',
        'transaction_date' => '2026-12-04',
    ]);

    $byAccount = $this->actingAs($user)->get(route('analytics.index', ['account_id' => $bank->id]));
    $byAccount->assertOk();
    $byAccount->assertViewHas('income', '0.00');
    $byAccount->assertViewHas('expense', '50.00');
    $byAccount->assertDontSee(Rupiah::format('200.00'), false);
    expect(collect($byAccount->viewData('accountRows'))->pluck('name')->all())->toBe(['Bank Filter']);

    $byCategory = $this->actingAs($user)->get(route('analytics.index', ['category_id' => $transport->id]));
    $byCategory->assertOk();
    $byCategory->assertViewHas('income', '0.00');
    $byCategory->assertViewHas('expense', '15.00');
    $byCategory->assertDontSee(Rupiah::format('200.00'), false);
    $byCategory->assertDontSee(Rupiah::format('50.00'), false);
});

test('analytics custom range compares the immediately previous range of the same length', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update(['opening_balance_date' => '2026-01-01']);
    $income = $user->categories()->where('type', 'income')->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '15.50',
        'transaction_date' => '2026-12-02',
        'description' => 'Dalam rentang',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '7.25',
        'transaction_date' => '2026-11-29',
        'description' => 'Rentang sebelumnya',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '9000.00',
        'transaction_date' => '2026-12-10',
        'description' => 'Di luar rentang',
    ]);

    $response = $this->actingAs($user)->get(route('analytics.index', [
        'period' => 'custom',
        'from' => '2026-12-01',
        'to' => '2026-12-03',
    ]));

    $response->assertOk();
    $response->assertViewHas('income', '15.50');
    $response->assertViewHas('previousIncome', '7.25');
    $response->assertViewHas('trendGranularity', 'day');
    $response->assertSee(Rupiah::format('15.50'), false);
    $response->assertSee(Rupiah::format('7.25'), false);
    $response->assertDontSee(Rupiah::format('9000.00'), false);
});

test('analytics rejects an invalid period, a reversed range, and another users account', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $other = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update(['opening_balance_date' => '2026-01-01']);
    $income = $user->categories()->where('type', 'income')->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '42.00',
        'transaction_date' => '2026-12-08',
        'description' => 'Milik sendiri',
    ]);
    Transaction::factory()->for($other)->create([
        'category_id' => $other->categories()->where('type', 'income')->first()->id,
        'amount' => '424242.00',
        'transaction_date' => '2026-12-08',
        'description' => 'Milik orang lain',
    ]);

    $invalidPeriod = $this->actingAs($user)->get(route('analytics.index', ['period' => 'nope']));
    $invalidPeriod->assertOk();
    $invalidPeriod->assertSee(__('analytics.invalid_period'), false);
    $invalidPeriod->assertViewHas('income', '42.00');

    $reversed = $this->actingAs($user)->get(route('analytics.index', [
        'period' => 'custom',
        'from' => '2026-12-20',
        'to' => '2026-12-01',
    ]));
    $reversed->assertSessionHasErrors('to');

    $foreign = $this->actingAs($user)->get(route('analytics.index', [
        'account_id' => $other->accounts()->first()->id,
    ]));
    $foreign->assertSessionHasErrors('account_id');
    $foreign->assertDontSee('Milik orang lain', false);
    $foreign->assertDontSee(Rupiah::format('424242.00'), false);
});

test('analytics shows empty states when the period has no transactions', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('analytics.index'));

    $response->assertOk();
    $response->assertViewHas('income', '0.00');
    $response->assertViewHas('expense', '0.00');
    $response->assertViewHas('net', '0.00');
    $response->assertViewHas('insights', []);
    $response->assertSee(__('analytics.no_income'), false);
    $response->assertSee(__('analytics.no_expense'), false);
    $response->assertSee(__('analytics.no_trend'), false);
    $response->assertSee(__('analytics.no_comparison'), false);
    $response->assertSee(__('analytics.no_insights'), false);
});

test('analytics renders english copy', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));
    app()->setLocale('en');

    $user = User::factory()->create();
    $user->update(['locale' => 'en']);

    $this->actingAs($user)
        ->get(route('analytics.index'))
        ->assertOk()
        ->assertSee('Financial overview', false)
        ->assertSee('This month', false)
        ->assertSee('There is not enough transaction data to summarize.', false);
});

test('analytics uses monthly buckets for the current year', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update(['opening_balance_date' => '2026-01-01']);
    $income = $user->categories()->where('type', 'income')->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '12.00',
        'transaction_date' => '2026-03-04',
    ]);

    $response = $this->actingAs($user)->get(route('analytics.index', ['period' => 'year']));

    $response->assertOk();
    $response->assertViewHas('trendGranularity', 'month');
    $response->assertViewHas('income', '12.00');
    $response->assertViewHas('previousIncome', '0.00');
    expect($response->viewData('trend'))->toHaveCount(12);
});
