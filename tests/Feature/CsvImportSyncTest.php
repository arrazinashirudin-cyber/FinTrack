<?php

use App\Models\Account;
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

afterEach(function () {
    CarbonImmutable::setTestNow();
});

/**
 * Build a fake uploaded CSV file with real content on disk.
 */
function syncUpload(string $content): UploadedFile
{
    $file = UploadedFile::fake()->create('sync.csv', strlen($content), 'text/csv');
    file_put_contents($file->getRealPath(), $content);

    return $file;
}

/**
 * Run the full CSV import flow (upload + confirm) for a user and return
 * the final response (result page on success).
 */
function importCsvSync(User $user, string $csv, array $overrides = []): TestResponse
{
    $test = test();

    $test->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => syncUpload($csv),
    ]);

    $token = session('fintrack_import_data')['batch_token'] ?? null;

    $response = $test->post(route('transactions.import.confirm'), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
        ...$overrides,
    ]);

    if ($response->headers->get('Location') === route('transactions.import.result')) {
        return $test->get(route('transactions.import.result'));
    }

    return $response;
}

/**
 * Long-lived bank account whose opening balance date does not hide
 * the imported history.
 */
function syncBankAccount(User $user): Account
{
    return $user->accounts()->create([
        'name' => 'Bank Sinkron',
        'type' => 'bank',
        'opening_balance' => '100000.00',
        'opening_balance_date' => '2026-01-01',
    ]);
}

test('CSV import saves transactions to the database', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = syncBankAccount($user);
    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();
    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-12-05,1500000,income,Pemasukan bulanan,'.$account->name.','.$income->name."\n"
        .'2026-12-07,60000,expense,Belanja mingguan,'.$account->name.','.$expense->name;

    importCsvSync($user, $csv)->assertOk()->assertSee('Impor CSV Berhasil');

    $rows = Transaction::query()->where('user_id', $user->id)->orderBy('transaction_date')->get();

    expect($rows)->toHaveCount(2)
        ->and($rows[0]->account_id)->toBe($account->id)
        ->and($rows[0]->category_id)->toBe($income->id)
        ->and((string) $rows[0]->amount)->toBe('1500000.00')
        ->and($rows[0]->transaction_date->toDateString())->toBe('2026-12-05')
        ->and($rows[1]->category_id)->toBe($expense->id)
        ->and((string) $rows[1]->amount)->toBe('60000.00')
        ->and($rows[1]->transaction_date->toDateString())->toBe('2026-12-07');
});

test('CSV transactions appear in the transaction list even before the opening balance date', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-11-10,250000,income,Riwayat November,'.$account->name.','.$category->name;

    importCsvSync($user, $csv)->assertOk();

    $this->actingAs($user)->get(route('transactions.index'))
        ->assertOk()
        ->assertSee('Riwayat November')
        ->assertSee('1 transaksi ditemukan', false);
});

test('CSV transactions affect the dashboard for the matching period', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = syncBankAccount($user);
    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-12-05,1500000,income,Pemasukan bulanan,'.$account->name.','.$income->name;

    importCsvSync($user, $csv)->assertOk();

    $this->actingAs($user)->get(route('dashboard', ['period' => 'month']))
        ->assertOk()
        ->assertSee('Rp 1.500.000')
        ->assertSee('Pemasukan bulanan');
});

test('CSV transactions affect the account balance', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = syncBankAccount($user);
    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-12-05,50000,income,Setoran CSV,'.$account->name.','.$income->name;

    importCsvSync($user, $csv)->assertOk();

    expect($account->runningBalance())->toBe('150000.00');

    $this->actingAs($user)->get(route('accounts.show', $account))
        ->assertOk()
        ->assertSee('Rp 150.000');
});

test('CSV transactions appear in analytics', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = syncBankAccount($user);
    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-12-05,75000,expense,Transportasi CSV,'.$account->name.','.$expense->name;

    importCsvSync($user, $csv)->assertOk();

    $this->actingAs($user)->get(route('analytics.index', ['period' => 'month']))
        ->assertOk()
        ->assertSee('Rp 75.000')
        ->assertSee($expense->name);
});

test('CSV expense transactions affect the budget', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = syncBankAccount($user);
    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();
    Budget::factory()->for($user)->create([
        'category_id' => $expense->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '100000.00',
    ]);

    $csv = "date,amount,type,title,account,category\n"
        .'2026-12-05,60000,expense,Belanja CSV,'.$account->name.','.$expense->name;

    importCsvSync($user, $csv)->assertOk();

    $this->actingAs($user)->get(route('budgets.index', ['year' => 2026, 'month' => 12]))
        ->assertOk()
        ->assertSee('Rp 60.000')
        ->assertSee('60%', false);
});

test('CSV income and expense are classified correctly on the dashboard', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = syncBankAccount($user);
    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();
    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-12-05,1500000,income,Pemasukan bulanan,'.$account->name.','.$income->name."\n"
        .'2026-12-06,200000,expense,Belanja bulanan,'.$account->name.','.$expense->name;

    importCsvSync($user, $csv)->assertOk();

    $response = $this->actingAs($user)->get(route('dashboard', ['period' => 'month']))
        ->assertOk()
        ->assertSee('Rp 1.500.000')
        ->assertSee('Rp 200.000');

    expect($response->viewData('income'))->toBe('1500000.00')
        ->and($response->viewData('expense'))->toBe('200000.00');
});

test('CSV transactions never mix between users', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $userA = User::factory()->create();
    $accountA = syncBankAccount($userA);
    $incomeA = $userA->categories()->where('type', 'income')->where('is_active', true)->first();
    $userB = User::factory()->create();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-12-05,1500000,income,Pemasukan milik A,'.$accountA->name.','.$incomeA->name;

    importCsvSync($userA, $csv)->assertOk();

    expect(Transaction::query()->where('user_id', $userB->id)->count())->toBe(0);

    $this->actingAs($userB)->get(route('transactions.index'))
        ->assertOk()
        ->assertDontSee('Pemasukan milik A');

    $this->actingAs($userB)->get(route('dashboard', ['period' => 'month']))
        ->assertOk()
        ->assertDontSee('Pemasukan milik A');
});

test('the period filter stays correct for CSV transactions', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = syncBankAccount($user);
    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-12-05,100000,income,Gaji Desember,'.$account->name.','.$income->name."\n"
        .'2026-11-20,200000,income,Gaji November,'.$account->name.','.$income->name;

    importCsvSync($user, $csv)->assertOk();

    $this->actingAs($user)->get(route('dashboard', ['period' => 'month']))
        ->assertOk()
        ->assertSee('Rp 100.000')
        ->assertDontSee('Rp 300.000');

    $this->actingAs($user)->get(route('dashboard', ['period' => 'last_month']))
        ->assertOk()
        ->assertSee('Rp 200.000');
});

test('manual transactions keep working alongside CSV transactions', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = syncBankAccount($user);
    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();
    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-12-05,100000,income,Income CSV,'.$account->name.','.$income->name;

    importCsvSync($user, $csv)->assertOk();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $account->id,
        'category_id' => $expense->id,
        'amount' => '50000',
        'title' => 'Makan manual',
        'description' => null,
        'transaction_date' => '2026-12-10',
    ])->assertRedirect(route('transactions.index'));

    expect(Transaction::query()->where('user_id', $user->id)->count())->toBe(2);

    $this->actingAs($user)->get(route('transactions.index'))
        ->assertOk()
        ->assertSee('Income CSV')
        ->assertSee('Makan manual');

    $this->actingAs($user)->get(route('dashboard', ['period' => 'month']))
        ->assertOk()
        ->assertSee('Rp 100.000')
        ->assertSee('Rp 50.000');
});

test('import warns when rows predate the account opening balance date', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-11-10,250000,income,Riwayat November,'.$account->name.','.$category->name;

    $test = test();

    $test->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => syncUpload($csv),
    ]);

    $token = session('fintrack_import_data')['batch_token'] ?? null;

    // Confirmation step shows the warning before saving
    $test->post(route('transactions.import.confirm'), [
        'confirm' => '0',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ])->assertOk()->assertSee('tanggal saldo awal', false);

    // Result page repeats the warning after saving
    $test->post(route('transactions.import.confirm'), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $test->get(route('transactions.import.result'))
        ->assertOk()
        ->assertSee('tanggal saldo awal', false);

    // The row is still stored and still listed
    expect(Transaction::query()->where('user_id', $user->id)->count())->toBe(1);

    $this->actingAs($user)->get(route('transactions.index'))
        ->assertOk()
        ->assertSee('Riwayat November');
});

test('import shows no pre-opening warning when all rows are on or after the opening balance date', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 19, 10, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();
    $account = syncBankAccount($user);
    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n"
        .'2026-12-05,150000,income,Gaji CSV,'.$account->name.','.$income->name;

    importCsvSync($user, $csv)
        ->assertOk()
        ->assertDontSee('tanggal saldo awal', false);
});
