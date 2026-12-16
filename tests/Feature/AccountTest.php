<?php

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Validation\ValidationException;

test('redirects guests away from account pages', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'index' => ['GET', '/accounts'],
    'create' => ['GET', '/accounts/create'],
    'store' => ['POST', '/accounts'],
    'show' => ['GET', '/accounts/1'],
    'edit' => ['GET', '/accounts/1/edit'],
    'update' => ['PUT', '/accounts/1'],
    'archive' => ['PATCH', '/accounts/1/archive'],
    'restore' => ['PATCH', '/accounts/1/restore'],
]);

test('lists the signed in user accounts with type, balance, status, and the active total', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update([
        'opening_balance' => '1000.00',
        'opening_balance_date' => '2026-06-10',
    ]);
    $user->accounts()->create([
        'name' => 'Dompet Lama',
        'type' => 'ewallet',
        'opening_balance' => '50.00',
        'opening_balance_date' => '2026-06-01',
        'archived_at' => now(),
    ]);
    $other->accounts()->first()->update(['name' => 'Akun Orang Lain']);

    $response = $this->actingAs($user)->get(route('accounts.index'));

    $response->assertOk();
    $response->assertSeeInOrder([
        __('accounts.total_active'),
        Rupiah::format('1000.00'),
        'Kas',
        __('accounts.types.cash'),
        __('accounts.active'),
        'Dompet Lama',
        __('accounts.types.ewallet'),
        Rupiah::format('50.00'),
        __('accounts.archived'),
    ]);
    $response->assertDontSee('Akun Orang Lain');
});

test('stores an account for the signed in user and ignores a submitted user id', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $response = $this->actingAs($user)->post(route('accounts.store'), [
        'name' => '  Tabungan  ',
        'type' => 'bank',
        'opening_balance' => '2500.50',
        'opening_balance_date' => '2026-04-01',
        'user_id' => $other->id,
        'archived_at' => now()->toDateTimeString(),
    ]);

    $account = $user->accounts()->where('name', 'Tabungan')->first();

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('accounts.show', $account))
        ->assertSessionHas('success', __('accounts.created'));

    expect($account)->not->toBeNull()
        ->and($account->user_id)->toBe($user->id)
        ->and($account->type)->toBe('bank')
        ->and($account->opening_balance)->toBe('2500.50')
        ->and($account->opening_balance_date->toDateString())->toBe('2026-04-01')
        ->and($account->archived_at)->toBeNull()
        ->and($account->runningBalance())->toBe('2500.50');

    expect($other->accounts()->where('name', 'Tabungan')->exists())->toBeFalse();
});

test('rejects invalid account input', function (array $overrides, string $field, string $message) {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('accounts.store'), array_merge([
        'name' => 'Darurat',
        'type' => 'other',
        'opening_balance' => '10.00',
        'opening_balance_date' => '2026-01-01',
    ], $overrides));

    $response->assertSessionHasErrors([$field => $message]);
})->with([
    'missing name' => [['name' => ''], 'name', 'Nama akun wajib diisi.'],
    'long name' => [['name' => str_repeat('a', 101)], 'name', 'Nama akun maksimal 100 karakter.'],
    'invalid type' => [['type' => 'crypto'], 'type', 'Jenis akun tidak valid.'],
    'too many decimals' => [['opening_balance' => '10.555'], 'opening_balance', 'Saldo awal maksimal memiliki 2 angka di belakang koma.'],
    'missing date' => [['opening_balance_date' => ''], 'opening_balance_date', 'Tanggal saldo awal wajib diisi.'],
]);

test('rejects a duplicate account name for the same user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('accounts.store'), [
        'name' => ' kas ',
        'type' => 'bank',
        'opening_balance' => '0',
        'opening_balance_date' => '2026-01-01',
    ]);

    $response->assertSessionHasErrors([
        'name' => 'Nama akun ini sudah digunakan.',
    ]);
});

test('updates account details without rewriting transaction history and applies the opening date', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $income = $user->categories()->where('type', 'income')->first();
    $transaction = Transaction::factory()->for($user)->create([
        'account_id' => $account->id,
        'category_id' => $income->id,
        'amount' => '500.00',
        'description' => 'Sebelum saldo awal',
        'transaction_date' => '2026-06-09',
    ]);
    $counted = Transaction::factory()->for($user)->create([
        'account_id' => $account->id,
        'category_id' => $income->id,
        'amount' => '25.50',
        'description' => 'Sesudah saldo awal',
        'transaction_date' => '2026-06-10',
    ]);

    $response = $this->actingAs($user)->put(route('accounts.update', $account), [
        'name' => 'Kas Utama',
        'type' => 'cash',
        'opening_balance' => '1000.00',
        'opening_balance_date' => '2026-06-10',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('accounts.show', $account))
        ->assertSessionHas('success', __('accounts.updated'));

    $transaction->refresh();
    $counted->refresh();
    $account->refresh();

    expect($transaction->amount)->toBe('500.00')
        ->and($transaction->transaction_date->toDateString())->toBe('2026-06-09')
        ->and($transaction->category_id)->toBe($income->id)
        ->and($counted->amount)->toBe('25.50')
        ->and($account->name)->toBe('Kas Utama')
        ->and($account->runningBalance())->toBe('1025.50');

    $this->actingAs($user)
        ->get(route('accounts.show', $account))
        ->assertOk()
        ->assertSee(Rupiah::format('1025.50'))
        ->assertSee('Sebelum saldo awal')
        ->assertSee('Sesudah saldo awal')
        ->assertSee(__('accounts.excluded'))
        ->assertSee(__('accounts.kinds.income'));
});

test('filters account history by period and search without treating a transfer as income', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();
    $cash->update([
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank',
        'opening_balance_date' => '2026-01-01',
    ]);
    $expense = $user->categories()->where('type', 'expense')->first();
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'amount' => '10.00',
        'description' => 'Makan siang',
        'transaction_date' => '2026-03-02',
    ]);
    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'amount' => '80.00',
        'description' => 'Sewa',
        'transaction_date' => '2026-05-02',
    ]);
    $user->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '7.25',
        'title' => 'Pindah dana',
        'transfer_date' => '2026-03-03',
    ]);

    $this->actingAs($user)
        ->get(route('accounts.show', ['account' => $cash, 'from' => '2026-03-01', 'to' => '2026-03-31', 'q' => 'Pindah']))
        ->assertOk()
        ->assertSee('Pindah dana')
        ->assertSee(__('accounts.kinds.transfer_out'))
        ->assertDontSee('Makan siang')
        ->assertDontSee('Sewa');
});

test('refuses another user account with not found', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $account = $owner->accounts()->first();

    $this->actingAs($other)->get(route('accounts.show', $account))->assertNotFound();
    $this->actingAs($other)->get(route('accounts.edit', $account))->assertNotFound();
    $this->actingAs($other)->put(route('accounts.update', $account), [
        'name' => 'Direbut',
        'type' => 'bank',
        'opening_balance' => '1.00',
        'opening_balance_date' => '2026-01-01',
    ])->assertNotFound();
    $this->actingAs($other)->patch(route('accounts.archive', $account))->assertNotFound();

    expect($account->fresh()->name)->toBe('Kas');
});

test('refuses to archive the last active account', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();

    $this->actingAs($user)
        ->patch(route('accounts.archive', $account))
        ->assertRedirect(route('accounts.index'))
        ->assertSessionHas('error', __('accounts.last_active'));

    expect($account->fresh()->archived_at)->toBeNull();
});

test('archives an extra account and blocks it from new transactions and transfers', function () {
    $user = User::factory()->create();
    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $expense = $user->categories()->where('type', 'expense')->first();
    Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $expense->id,
        'amount' => '15.00',
        'transaction_date' => '2026-02-01',
    ]);

    $this->actingAs($user)
        ->patch(route('accounts.archive', $bank))
        ->assertRedirect(route('accounts.index'))
        ->assertSessionHas('success', __('accounts.archived_success'));

    expect($bank->fresh()->archived_at)->not->toBeNull();

    $this->actingAs($user)
        ->get(route('accounts.show', $bank))
        ->assertOk()
        ->assertSee(__('accounts.archived'))
        ->assertSee(Rupiah::format('15.00'));

    expect(fn () => Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $expense->id,
    ]))->toThrow(ValidationException::class);

    $cash = $user->accounts()->whereKeyNot($bank->id)->first();

    expect(fn () => $user->transfers()->create([
        'from_account_id' => $bank->id,
        'to_account_id' => $cash->id,
        'amount' => '5.00',
        'title' => 'Dari arsip',
        'transfer_date' => '2026-02-02',
    ]))->toThrow(ValidationException::class);

    $created = Transaction::factory()->for($user)->create([
        'category_id' => $expense->id,
        'amount' => '9.00',
    ]);

    expect($created->account_id)->toBe($cash->id);
});

test('renders the account pages in English when the locale is English', function () {
    $user = User::factory()->create();
    $user->update(['locale' => 'en']);
    app()->setLocale('en');

    $this->actingAs($user)
        ->get(route('accounts.index'))
        ->assertOk()
        ->assertSee('Accounts')
        ->assertSee('Cash')
        ->assertSee('Total balance of active accounts');
});
