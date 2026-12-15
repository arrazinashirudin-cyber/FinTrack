<?php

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

test('dashboard displays negative net balance accurately when monthly expense exceeds income', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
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
