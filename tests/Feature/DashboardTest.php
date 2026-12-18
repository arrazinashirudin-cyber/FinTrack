<?php

use App\Models\Account;
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;

afterEach(function () {
    CarbonImmutable::setTestNow();
    $this->travelBack();
});

test('configures timezone and locale for Indonesia', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(config('app.locale'))->toBe('id')
        ->and(config('app.fallback_locale'))->toBe('id');
});

test('formats Rupiah without losing decimal values', function () {
    expect(Rupiah::format('0.00'))->toBe('Rp 0')
        ->and(Rupiah::format('25000.00'))->toBe('Rp 25.000')
        ->and(Rupiah::format('25500.50'))->toBe('Rp 25.500,50')
        ->and(Rupiah::format('125750.75'))->toBe('Rp 125.750,75')
        ->and(Rupiah::format('1000.05'))->toBe('Rp 1.000,05')
        ->and(Rupiah::format('-45000.25'))->toBe('-Rp 45.000,25');
});

test('dashboard calculates only current month income, expense, and balance for the signed in user', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $user->accounts()->first()->update(['opening_balance_date' => '2026-11-01']);
    $other = User::factory()->create();

    $income = $user->categories()->where('type', 'income')->first();
    $expense = $user->categories()->where('type', 'expense')->first();
    $otherIncome = $other->categories()->where('type', 'income')->first();
    $otherExpense = $other->categories()->where('type', 'expense')->first();

    // Bulan sebelumnya (tidak boleh dihitung di Desember 2026)
    Transaction::factory()->for($user)->create([
        'category_id' => $income->id,
        'amount' => '5000000.00',
        'transaction_date' => '2026-11-30',
        'description' => 'Gaji November',
    ]);
    Transaction::factory()->for($user)->create([
        'category_id' => $expense->id,
        'amount' => '900000.00',
        'transaction_date' => '2026-11-15',
        'description' => 'Belanja November',
    ]);

    // Bulan berjalan (Desember 2026, termasuk tanggal awal & akhir bulan)
    Transaction::factory()->for($user)->create([
        'category_id' => $income->id,
        'amount' => '150000.75',
        'transaction_date' => '2026-12-01',
        'description' => 'Pemasukan Awal Bulan',
    ]);
    Transaction::factory()->for($user)->create([
        'category_id' => $expense->id,
        'amount' => '40000.25',
        'transaction_date' => '2026-12-31',
        'description' => 'Pengeluaran Akhir Bulan',
    ]);

    // Transaksi pengguna lain di bulan berjalan (tidak boleh dihitung)
    Transaction::factory()->for($other)->create([
        'category_id' => $otherIncome->id,
        'amount' => '9999999.00',
        'transaction_date' => '2026-12-10',
        'description' => 'Pemasukan Orang Lain',
    ]);
    Transaction::factory()->for($other)->create([
        'category_id' => $otherExpense->id,
        'amount' => '8888888.00',
        'transaction_date' => '2026-12-10',
        'description' => 'Pengeluaran Orang Lain',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertViewHas('income', '150000.75');
    $response->assertViewHas('expense', '40000.25');
    $response->assertViewHas('balance', '110000.50');
    $response->assertSee('Rp 150.000,75');
    $response->assertSee('Rp 40.000,25');
    $response->assertSee('Rp 110.000,50');
    $response->assertDontSee('9.999.999');
    $response->assertDontSee('Pemasukan Orang Lain');
});

test('dashboard summarizes current month budgets with the shared expense rules', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $other = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update(['opening_balance_date' => '2026-12-10']);
    $bank = $user->accounts()->create([
        'name' => 'Bank Anggaran Dashboard',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $food = $user->categories()->where('name', 'Makanan')->first();
    $transport = $user->categories()->where('name', 'Transportasi')->first();
    $income = $user->categories()->where('type', 'income')->first();
    $otherCategory = $other->categories()->create([
        'name' => 'Anggaran Privat',
        'type' => 'expense',
        'is_active' => true,
    ]);

    Budget::factory()->for($user)->create([
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '1000.00',
    ]);
    Budget::factory()->for($user)->create([
        'category_id' => $transport->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '500.00',
    ]);
    Budget::factory()->for($user)->create([
        'category_id' => $food->id,
        'year' => 2026,
        'month' => 11,
        'amount' => '5000.00',
    ]);
    Budget::factory()->for($other)->create([
        'category_id' => $otherCategory->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '90000.00',
    ]);

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $food->id,
        'amount' => '400.00',
        'transaction_date' => '2026-12-10',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $food->id,
        'amount' => '200.00',
        'transaction_date' => '2026-12-09',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $food->id,
        'amount' => '100.00',
        'transaction_date' => '2026-12-05',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $transport->id,
        'amount' => '600.00',
        'transaction_date' => '2026-12-31',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $income->id,
        'amount' => '9000.00',
        'transaction_date' => '2026-12-15',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $food->id,
        'amount' => '800.00',
        'transaction_date' => '2027-01-01',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $food->id,
        'amount' => '700.00',
        'transaction_date' => '2026-11-15',
    ]);
    Transaction::factory()->for($other)->create([
        'category_id' => $otherCategory->id,
        'amount' => '99999.00',
        'transaction_date' => '2026-12-15',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard', ['period' => 'last_month']));

    $response->assertOk();
    $response->assertViewHas('budgetSummary', function (array $summary): bool {
        return $summary['monthLabel'] === 'Desember 2026'
            && $summary['total'] === '1500.00'
            && $summary['spent'] === '1100.00'
            && $summary['remaining'] === '400.00'
            && $summary['percent'] === 73
            && $summary['status'] === 'safe'
            && $summary['overBudgetCount'] === 1
            && count($summary['rows']) === 2
            && $summary['topCategory']['budget']->category->name === 'Transportasi'
            && $summary['topCategory']['usage']['percent'] === 120;
    });
    $response->assertSee('Ringkasan anggaran', false);
    $response->assertSee('Transportasi', false);
    $response->assertSee('120%', false);
    $response->assertSee('Makanan', false);
    $response->assertSee('Melebihi anggaran', false);
    $response->assertDontSee('Anggaran Privat', false);
});

test('dashboard shows budgets with no transactions and reports usage above one hundred percent', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $food = $user->categories()->where('name', 'Makanan')->first();
    $transport = $user->categories()->where('name', 'Transportasi')->first();
    $user->accounts()->first()->update(['opening_balance_date' => '2026-12-01']);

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
        'amount' => '10.00',
    ]);
    Transaction::factory()->for($user)->create([
        'category_id' => $food->id,
        'amount' => '150.25',
        'transaction_date' => '2026-12-15',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertViewHas('budgetSummary', function (array $summary): bool {
        return $summary['total'] === '110.00'
            && $summary['spent'] === '150.25'
            && $summary['remaining'] === '-40.25'
            && $summary['percent'] === 137
            && $summary['rows'][0]['budget']->category->name === 'Makanan'
            && $summary['rows'][0]['usage']['percent'] === 150
            && $summary['rows'][1]['usage']['spent'] === '0.00';
    });
    $response->assertSee('137%', false);
    $response->assertSee('150%', false);
    $response->assertSee('Makanan', false);
    $response->assertSee('Transportasi', false);
});

test('dashboard offers to create a budget when the current month has none', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertViewHas('budgetSummary', fn (array $summary): bool => ! $summary['hasBudgets']
        && $summary['total'] === '0.00'
        && $summary['spent'] === '0.00'
        && $summary['remaining'] === '0.00'
        && $summary['percent'] === 0
        && $summary['rows'] === []);
    $response->assertSee('Belum ada anggaran untuk bulan ini.', false);
    $response->assertSee('Buat anggaran pertama', false);
    $response->assertSee(e(route('budgets.create', ['year' => 2026, 'month' => 12])), false);
});

test('dashboard displays negative net balance accurately when monthly expense exceeds income', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $user->accounts()->first()->update(['opening_balance_date' => '2026-11-01']);
    $income = $user->categories()->where('type', 'income')->first();
    $expense = $user->categories()->where('type', 'expense')->first();

    Transaction::factory()->for($user)->create([
        'category_id' => $income->id,
        'amount' => '100000.25',
        'transaction_date' => '2026-12-05',
    ]);
    Transaction::factory()->for($user)->create([
        'category_id' => $expense->id,
        'amount' => '150000.75',
        'transaction_date' => '2026-12-06',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('Rp 100.000,25');
    $response->assertSee('Rp 150.000,75');
    $response->assertSee('-Rp 50.000,50');
});

test('transactions list preserves decimal values without rounding', function () {
    $user = User::factory()->create();
    $income = $user->categories()->where('type', 'income')->first();
    $expense = $user->categories()->where('type', 'expense')->first();

    Transaction::factory()->for($user)->create([
        'category_id' => $income->id,
        'amount' => '250500.50',
        'transaction_date' => '2026-12-10',
        'description' => 'Bonus Desimal',
    ]);
    Transaction::factory()->for($user)->create([
        'category_id' => $expense->id,
        'amount' => '12750.25',
        'transaction_date' => '2026-12-11',
        'description' => 'Kopi Desimal',
    ]);

    $response = $this->actingAs($user)->get(route('transactions.index'));

    $response->assertOk();
    $response->assertSee('+ Rp 250.500,50');
    $response->assertSee('- Rp 12.750,25');
});

test('dashboard transitions accurately across month and year boundaries in Asia Jakarta timezone', function () {
    $user = User::factory()->create();
    $income = $user->categories()->where('type', 'income')->first();
    $expense = $user->categories()->where('type', 'expense')->first();

    Transaction::factory()->for($user)->create([
        'category_id' => $income->id,
        'amount' => '300000.00',
        'transaction_date' => '2026-12-31',
        'description' => 'Pendapatan Akhir Tahun',
    ]);
    Transaction::factory()->for($user)->create([
        'category_id' => $expense->id,
        'amount' => '50000.00',
        'transaction_date' => '2027-01-01',
        'description' => 'Belanja Tahun Baru',
    ]);

    // 31 Desember 2026 23:30 WIB (masih Desember 2026)
    $this->travelTo(CarbonImmutable::create(2026, 12, 31, 23, 30, 0, 'Asia/Jakarta'));

    $decemberResponse = $this->actingAs($user)->get(route('dashboard'));
    $decemberResponse->assertOk();
    $decemberResponse->assertViewHas('income', '300000.00');
    $decemberResponse->assertViewHas('expense', '0.00');
    $decemberResponse->assertViewHas('balance', '300000.00');
    $decemberResponse->assertViewHas('currentPeriodLabel', 'Desember 2026');
    $decemberResponse->assertSee('Rp 300.000');
    $decemberResponse->assertSee('Rp 0');

    // 31 Desember 2026 18:00 UTC = 1 Januari 2027 01:00 WIB (sudah masuk Januari 2027 di Asia/Jakarta)
    $this->travelTo(CarbonImmutable::create(2026, 12, 31, 18, 0, 0, 'UTC'));

    $januaryResponse = $this->actingAs($user)->get(route('dashboard'));
    $januaryResponse->assertOk();
    $januaryResponse->assertViewHas('income', '0.00');
    $januaryResponse->assertViewHas('expense', '50000.00');
    $januaryResponse->assertViewHas('balance', '-50000.00');
    $januaryResponse->assertViewHas('currentPeriodLabel', 'Januari 2027');
    $januaryResponse->assertSee('Rp 0');
    $januaryResponse->assertSee('Rp 50.000');
    $januaryResponse->assertSee('-Rp 50.000');
});

test('totals active account balances and ignores activity before the opening date', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update([
        'opening_balance' => '1000.00',
        'opening_balance_date' => '2026-12-01',
    ]);
    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank Aktif',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-12-01',
    ]);
    Account::factory()->for($user)->create([
        'name' => 'Dompet Arsip',
        'type' => 'ewallet',
        'opening_balance' => '9000.00',
        'opening_balance_date' => '2026-01-01',
        'archived_at' => now(),
    ]);
    $income = $user->categories()->where('type', 'income')->first();
    $expense = $user->categories()->where('type', 'expense')->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '500.00',
        'transaction_date' => '2026-11-30',
        'description' => 'Sebelum saldo awal',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '25.50',
        'transaction_date' => '2026-12-02',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'amount' => '10.00',
        'transaction_date' => '2026-12-03',
    ]);
    $user->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '7.25',
        'title' => 'Pindah dashboard',
        'transfer_date' => '2026-12-04',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertViewHas('income', '25.50');
    $response->assertViewHas('expense', '10.00');
    $response->assertViewHas('balance', '15.50');
    $response->assertViewHas('totalBalance', '1015.50');
    $response->assertSee('Bank Aktif');
    $response->assertSee('Pindah dashboard');
    $response->assertDontSee('Dompet Arsip');
    $response->assertDontSee('Sebelum saldo awal');
});

test('filters dashboard income to the selected period and keeps transfers out of it', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $other = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update(['opening_balance' => '0.00', 'opening_balance_date' => '2026-01-01']);
    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $income = $user->categories()->where('type', 'income')->first();
    $otherIncome = $other->categories()->where('type', 'income')->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '80.00',
        'description' => 'Gaji November',
        'transaction_date' => '2026-11-10',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '20.00',
        'description' => 'Gaji Desember',
        'transaction_date' => '2026-12-10',
    ]);
    Transaction::factory()->for($other)->create([
        'category_id' => $otherIncome->id,
        'amount' => '700.00',
        'description' => 'Gaji orang lain',
        'transaction_date' => '2026-11-10',
    ]);
    $user->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '30.00',
        'title' => 'Transfer November',
        'transfer_date' => '2026-11-12',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard', ['period' => 'last_month']));

    $response->assertOk();
    $response->assertViewHas('income', '80.00');
    $response->assertViewHas('expense', '0.00');
    $response->assertViewHas('balance', '80.00');
    $response->assertSee('Gaji November');
    $response->assertSee('Transfer November');
    $response->assertDontSee('Gaji Desember');
    $response->assertDontSee('Gaji orang lain');
});

test('rejects an invalid custom dashboard range', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', ['period' => 'custom', 'from' => '2026-12-20', 'to' => '2026-12-01']))
        ->assertSessionHasErrors('to');

    $this->actingAs($user)
        ->get(route('dashboard', ['period' => 'nope']))
        ->assertOk()
        ->assertSee(__('dashboard.invalid_period'));
});
