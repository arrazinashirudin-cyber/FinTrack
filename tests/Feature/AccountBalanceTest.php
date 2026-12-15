<?php

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Observers\UserObserver;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;

afterEach(function () {
    CarbonImmutable::setTestNow();
    $this->travelBack();
});

test('creates a zero-balance cash account for a new user', function () {
    $this->travelTo(CarbonImmutable::create(2026, 12, 15, 9, 0, 0, 'Asia/Jakarta'));

    $user = User::factory()->create();

    $account = $user->accounts()->first();

    expect($user->accounts)->toHaveCount(1)
        ->and($account)->not->toBeNull()
        ->and($account->name)->toBe('Kas')
        ->and($account->type)->toBe('cash')
        ->and($account->opening_balance)->toBe('0.00')
        ->and($account->opening_balance_date->toDateString())->toBe('2026-12-15')
        ->and($account->runningBalance())->toBe('0.00');
});

test('keeps transaction amount, date, and category when the default account is ensured again', function () {
    $user = User::factory()->create();
    $transaction = Transaction::factory()->for($user)->create([
        'amount' => '321.45',
        'transaction_date' => '2026-11-02',
        'description' => 'Tetap',
    ]);
    $categoryId = $transaction->category_id;

    UserObserver::ensureDefaultCashAccount($user);
    $transaction->refresh();

    expect($user->accounts()->count())->toBe(1)
        ->and($transaction->amount)->toBe('321.45')
        ->and($transaction->transaction_date->toDateString())->toBe('2026-11-02')
        ->and($transaction->category_id)->toBe($categoryId)
        ->and($transaction->description)->toBe('Tetap')
        ->and($transaction->account_id)->toBe($user->accounts()->value('id'));
});

test('excludes activity before the opening balance date and keeps transfers out of income', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update([
        'opening_balance' => '1000.00',
        'opening_balance_date' => '2026-06-10',
    ]);
    $income = $user->categories()->where('type', 'income')->first();
    $expense = $user->categories()->where('type', 'expense')->first();
    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-06-10',
    ]);

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '500.00',
        'transaction_date' => '2026-06-09',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '25.50',
        'transaction_date' => '2026-06-10',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'amount' => '10.00',
        'transaction_date' => '2026-06-11',
    ]);
    $user->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '5.00',
        'title' => 'Pindah awal',
        'transfer_date' => '2026-06-09',
    ]);
    $user->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '7.25',
        'title' => 'Pindah',
        'transfer_date' => '2026-06-10',
    ]);

    expect($cash->runningBalance())->toBe('1008.25')
        ->and($bank->runningBalance())->toBe('7.25');
});

test('allows a running balance to become negative', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $account->update([
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $expense = $user->categories()->where('type', 'expense')->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $account->id,
        'category_id' => $expense->id,
        'amount' => '40.50',
        'transaction_date' => '2026-01-02',
    ]);

    expect($account->runningBalance())->toBe('-40.50');
});

test('rejects a transaction assigned to another user account', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    expect(fn () => Transaction::factory()->for($user)->create([
        'account_id' => $other->accounts()->value('id'),
    ]))->toThrow(QueryException::class);
});

test('removes accounts and transactions when the user is deleted', function () {
    $user = User::factory()->create();
    Transaction::factory()->for($user)->create(['amount' => '20.00']);
    $userId = $user->id;

    $user->delete();

    expect(User::query()->find($userId))->toBeNull()
        ->and(Transaction::query()->where('user_id', $userId)->exists())->toBeFalse()
        ->and(Account::query()->where('user_id', $userId)->exists())->toBeFalse();
});
