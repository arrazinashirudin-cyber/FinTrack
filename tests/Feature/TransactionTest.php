
<?php

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;

test('redirects guests to the login page', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'index' => ['GET', '/transactions'],
    'create' => ['GET', '/transactions/create'],
    'store' => ['POST', '/transactions'],
    'edit' => ['GET', '/transactions/1/edit'],
    'update' => ['PUT', '/transactions/1'],
    'show' => ['GET', '/transactions/1'],
    'destroy' => ['DELETE', '/transactions/1'],
]);

test('lists only the signed in user transactions', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Transaction::factory()->for($user)->create([
        'description' => 'Milik saya',
    ]);

    Transaction::factory()->for($other)->create([
        'description' => 'Milik orang lain',
    ]);

    $response = $this->actingAs($user)->get(route('transactions.index'));

    $response->assertOk();
    $response->assertSee('Milik saya');
    $response->assertDontSee('Milik orang lain');
});

test('renders the calculator on the transaction form without saving a transaction', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('transactions.create'));

    $response->assertOk()
        ->assertSee('id="calculator-toggle"', false)
        ->assertSee('type="button" id="calculator-use-result"', false)
        ->assertSee('type="text"', false)
        ->assertSee('data-amount-input', false)
        ->assertSee('data-theme-switcher', false)
        ->assertSee('data-theme-choice="light"', false)
        ->assertSee('data-theme-choice="dark"', false)
        ->assertSee('data-theme-choice="system"', false)
        ->assertSee('data-theme-thumb', false)
        ->assertSee('name="amount"', false);

    $this->assertDatabaseCount('transactions', 0);
});

test('stores a transaction for the signed in user and ignores a submitted user id', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $category = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $accountId = $user->accounts()->value('id');

    $response = $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
        'account_id' => $accountId,
        'category_id' => $category->id,
        'amount' => '150000',
        'transaction_date' => '2026-12-01',
        'description' => 'Gaji Desember',
        'user_id' => $other->id,
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('transactions.index'))
        ->assertSessionHas('success', 'Transaksi berhasil ditambahkan.');

    $transaction = Transaction::query()->whereBelongsTo($user)->first();

    expect($transaction)->not->toBeNull()
        ->and($transaction->user_id)->toBe($user->id)
        ->and($transaction->account_id)->toBe($accountId)
        ->and($transaction->category_id)->toBe($category->id)
        ->and($transaction->amount)->toBe('150000.00')
        ->and($transaction->transaction_date->toDateString())->toBe('2026-12-01')
        ->and($transaction->description)->toBe('Gaji Desember');

    expect(Transaction::query()->whereBelongsTo($other)->exists())->toBeFalse();
});

test('rejects a category that does not belong to the signed in user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $category = $other->categories()->where('type', 'expense')->where('is_active', true)->first();

    $response = $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $user->accounts()->value('id'),
        'category_id' => $category->id,
        'amount' => '10000',
        'transaction_date' => '2026-12-01',
        'description' => 'Makan',
    ]);

    $response->assertSessionHasErrors([
        'category_id' => 'Kategori tidak valid untuk jenis transaksi ini.',
    ]);

    $this->assertDatabaseCount('transactions', 0);
});

test('rejects a category whose type does not match the transaction', function () {
    $user = User::factory()->create();
    $category = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $response = $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $user->accounts()->value('id'),
        'category_id' => $category->id,
        'amount' => '10000',
        'transaction_date' => '2026-12-01',
    ]);

    $response->assertSessionHasErrors([
        'category_id' => 'Kategori tidak valid untuk jenis transaksi ini.',
    ]);

    $this->assertDatabaseCount('transactions', 0);
});

test('rejects an inactive category for a new transaction', function () {
    $user = User::factory()->create();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();
    $category->update(['is_active' => false]);

    $response = $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $user->accounts()->value('id'),
        'category_id' => $category->id,
        'amount' => '10000',
        'transaction_date' => '2026-12-01',
    ]);

    $response->assertSessionHasErrors([
        'category_id' => 'Kategori tidak valid untuk jenis transaksi ini.',
    ]);

    $this->assertDatabaseCount('transactions', 0);
});

test('rejects invalid transaction input', function (array $overrides, string $field, string $message) {
    $user = User::factory()->create();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $response = $this->actingAs($user)->post(route('transactions.store'), array_merge([
        'type' => 'expense',
        'account_id' => $user->accounts()->value('id'),
        'category_id' => $category->id,
        'amount' => '10000',
        'transaction_date' => '2026-12-01',
        'description' => 'Makan',
    ], $overrides));

    $response->assertSessionHasErrors([$field => $message]);
    $this->assertDatabaseCount('transactions', 0);
})->with([
    'missing account' => [['account_id' => ''], 'account_id', 'Akun wajib dipilih.'],
    'missing type' => [['type' => ''], 'type', 'Jenis transaksi wajib dipilih.'],
    'unknown type' => [['type' => 'transfer'], 'type', 'Jenis transaksi harus pemasukan atau pengeluaran.'],
    'missing category' => [['category_id' => ''], 'category_id', 'Kategori wajib dipilih.'],
    'missing amount' => [['amount' => ''], 'amount', 'Nominal wajib diisi.'],
    'non numeric amount' => [['amount' => 'sepuluh'], 'amount', 'Nominal harus berupa angka.'],
    'zero amount' => [['amount' => '0'], 'amount', 'Nominal harus lebih besar dari nol.'],
    'negative amount' => [['amount' => '-5'], 'amount', 'Nominal harus lebih besar dari nol.'],
    'too many decimals' => [['amount' => '10.999'], 'amount', 'Nominal maksimal memiliki 2 angka di belakang koma.'],
    'amount above column limit' => [['amount' => '10000000000000'], 'amount', 'Nominal terlalu besar.'],
    'missing date' => [['transaction_date' => ''], 'transaction_date', 'Tanggal transaksi wajib diisi.'],
    'invalid date' => [['transaction_date' => 'bukan-tanggal'], 'transaction_date', 'Tanggal transaksi tidak valid.'],
    'description too long' => [['description' => str_repeat('a', 1001)], 'description', 'Keterangan maksimal 1000 karakter.'],
]);

test('updates a transaction without changing its owner', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $category = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $transaction = Transaction::factory()->for($user)->create([
        'amount' => '10000.00',
        'description' => 'Catatan lama',
    ]);

    $response = $this->actingAs($user)->put(route('transactions.update', $transaction), [
        'type' => 'income',
        'account_id' => $transaction->account_id,
        'category_id' => $category->id,
        'amount' => '175000.50',
        'transaction_date' => '2026-12-15',
        'description' => 'Gaji diperbarui',
        'user_id' => $other->id,
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('transactions.index'))
        ->assertSessionHas('success', 'Transaksi berhasil diperbarui.');

    $transaction->refresh();

    expect($transaction->user_id)->toBe($user->id);
    expect($transaction->category_id)->toBe($category->id);
    expect($transaction->amount)->toBe('175000.50');
    expect($transaction->transaction_date->toDateString())->toBe('2026-12-15');
    expect($transaction->description)->toBe('Gaji diperbarui');
});

test('keeps the current category when it is no longer active', function () {
    $user = User::factory()->create();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $transaction = Transaction::factory()->for($user)->create([
        'category_id' => $category->id,
    ]);

    $category->update(['is_active' => false]);

    $response = $this->actingAs($user)->put(route('transactions.update', $transaction), [
        'type' => 'expense',
        'account_id' => $transaction->account_id,
        'category_id' => $category->id,
        'amount' => '12000',
        'transaction_date' => '2026-12-03',
        'description' => 'Masih kategori lama',
    ]);

    $response->assertSessionHasNoErrors()->assertRedirect(route('transactions.index'));

    $this->assertDatabaseHas('transactions', [
        'id' => $transaction->id,
        'category_id' => $category->id,
        'amount' => '12000.00',
        'description' => 'Masih kategori lama',
    ]);
});

test('returns 404 when another user requests a transaction', function (string $method, string $routeName) {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $transaction = Transaction::factory()->for($owner)->create([
        'amount' => '10000.00',
        'description' => 'Catatan uji',
    ]);

    $this->actingAs($other)->call($method, route($routeName, $transaction), [
        'type' => 'expense',
        'category_id' => $transaction->category_id,
        'amount' => '1',
        'transaction_date' => '2026-01-01',
        'description' => 'Diubah',
    ])->assertNotFound();

    $this->assertModelExists($transaction);

    $this->assertDatabaseHas('transactions', [
        'id' => $transaction->id,
        'amount' => '10000.00',
        'description' => 'Catatan uji',
    ]);
})->with([
    'edit' => ['GET', 'transactions.edit'],
    'update' => ['PUT', 'transactions.update'],
    'show' => ['GET', 'transactions.show'],
    'delete' => ['DELETE', 'transactions.destroy'],
]);

test('deletes the signed in user transaction', function () {
    $user = User::factory()->create();
    $transaction = Transaction::factory()->for($user)->create();

    $response = $this->actingAs($user)->delete(route('transactions.destroy', $transaction));

    $response
        ->assertRedirect(route('transactions.index'))
        ->assertSessionHas('success', 'Transaksi berhasil dihapus.');

    $this->assertModelMissing($transaction);
});

test('escapes transaction descriptions on the list', function () {
    $user = User::factory()->create();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();
    $description = "<script>alert('xss')</script>";

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $user->accounts()->value('id'),
        'category_id' => $category->id,
        'amount' => '2500',
        'transaction_date' => '2026-12-01',
        'description' => $description,
    ])->assertSessionHasNoErrors();

    $response = $this->actingAs($user)->get(route('transactions.index'));

    $response->assertOk();
    $response->assertSee($description);
    $response->assertDontSee($description, false);
});

test('shows the new income and expense on the dashboard', function () {
    $user = User::factory()->create();
    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();
    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $account = $user->accounts()->first();
    $account->update(['opening_balance_date' => '2026-01-01']);
    $accountId = $account->id;

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
        'account_id' => $accountId,
        'category_id' => $income->id,
        'amount' => '150000',
        'transaction_date' => '2026-12-02',
        'description' => 'Gaji Desember',
    ])->assertSessionHasNoErrors();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $accountId,
        'category_id' => $expense->id,
        'amount' => '40000',
        'transaction_date' => '2026-12-03',
        'description' => 'Makan siang',
    ])->assertSessionHasNoErrors();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('150.000');
    $response->assertSee('40.000');
    $response->assertSee('Rp 110.000');
    $response->assertSee('Gaji Desember');
    $response->assertSee('Makan siang');
});

test('removes a deleted transaction from the dashboard totals', function () {
    $user = User::factory()->create();
    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $transaction = Transaction::factory()->for($user)->create([
        'category_id' => $income->id,
        'amount' => '150000.00',
        'description' => 'Gaji Desember',
        'transaction_date' => '2026-12-02',
    ]);

    $this->actingAs($user)->delete(route('transactions.destroy', $transaction));

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('Rp 0');
    $response->assertDontSee('Gaji Desember');
});

test('records income and expense on the selected account and changes its balance', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();

    $cash->update([
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();
    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
        'account_id' => $bank->id,
        'category_id' => $income->id,
        'title' => 'Gaji',
        'amount' => '100.00',
        'transaction_date' => '2026-03-01',
        'description' => 'Masuk bank',
    ])->assertSessionHasNoErrors();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'title' => 'Makan',
        'amount' => '30.00',
        'transaction_date' => '2026-03-02',
        'description' => 'Keluar kas',
    ])->assertSessionHasNoErrors();

    expect($bank->runningBalance())->toBe('100.00')
        ->and($cash->runningBalance())->toBe('-30.00');

    $this->actingAs($user)
        ->get(route('transactions.show', $user->transactions()->where('title', 'Gaji')->first()))
        ->assertOk()
        ->assertSee('Gaji')
        ->assertSee(__('transactions.income'))
        ->assertSee('Bank')
        ->assertSee('Masuk bank')
        ->assertSee('01/03/2026');
});

test('moves a transaction to another active account and restores the previous balance', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();

    $cash->update([
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $transaction = Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'amount' => '30.00',
        'transaction_date' => '2026-02-01',
    ]);

    expect($cash->runningBalance())->toBe('-30.00');

    $this->actingAs($user)->put(route('transactions.update', $transaction), [
        'type' => 'expense',
        'account_id' => $bank->id,
        'category_id' => $expense->id,
        'amount' => '30.00',
        'transaction_date' => '2026-02-01',
    ])->assertSessionHasNoErrors();

    expect($cash->fresh()->runningBalance())->toBe('0.00')
        ->and($bank->fresh()->runningBalance())->toBe('-30.00')
        ->and($transaction->fresh()->account_id)->toBe($bank->id);
});

test('removes a deleted transaction from the account balance', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();

    $cash->update([
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $transaction = Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '100.00',
        'transaction_date' => '2026-02-01',
    ]);

    expect($cash->runningBalance())->toBe('100.00');

    $this->actingAs($user)
        ->delete(route('transactions.destroy', $transaction))
        ->assertRedirect(route('transactions.index'));

    expect($cash->fresh()->runningBalance())->toBe('0.00');
});

test('ignores a transaction dated before the account opening balance date', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();

    $cash->update([
        'opening_balance' => '1000.00',
        'opening_balance_date' => '2026-06-10',
    ]);

    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '500.00',
        'transaction_date' => '2026-06-09',
        'description' => 'Sebelum saldo awal',
    ])->assertSessionHasNoErrors();

    expect($cash->fresh()->runningBalance())->toBe('1000.00');

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '25.50',
        'transaction_date' => '2026-06-10',
    ])->assertSessionHasNoErrors();

    expect($cash->fresh()->runningBalance())->toBe('1025.50');
});

test('dashboard excludes income before opening balance date', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();

    $cash->update([
        'opening_balance' => '1000.00',
        'opening_balance_date' => '2026-06-10',
    ]);

    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '500.00',
        'transaction_date' => '2026-06-09',
        'description' => 'Before opening date',
    ])->assertSessionHasNoErrors();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '25.50',
        'transaction_date' => '2026-06-10',
        'description' => 'On opening date',
    ])->assertSessionHasNoErrors();

    $response = $this->actingAs($user)->get(route('dashboard', [
        'period' => 'custom',
        'from' => '2026-06-10',
        'to' => '2026-06-10',
    ]));

    $response->assertOk();
    $response->assertDontSee('+ Rp 500,00');
    $response->assertSee('+ Rp 25,50');
});

test('dashboard excludes expense before opening balance date', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();

    $cash->update([
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-06-10',
    ]);

    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'amount' => '50.00',
        'transaction_date' => '2026-06-09',
        'description' => 'Before opening date expense',
    ])->assertSessionHasNoErrors();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'amount' => '25.50',
        'transaction_date' => '2026-06-10',
        'description' => 'On opening date expense',
    ])->assertSessionHasNoErrors();

    $response = $this->actingAs($user)->get(route('dashboard', [
        'period' => 'custom',
        'from' => '2026-06-10',
        'to' => '2026-06-10',
    ]));

    $response->assertDontSee('- Rp 50,00');
    $response->assertSee('- Rp 25,50');
});

test('dashboard calculates income and expense on opening balance date', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();

    $cash->update([
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-06-10',
    ]);

    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();
    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'amount' => '100.00',
        'transaction_date' => '2026-06-10',
        'description' => 'On opening date income',
    ])->assertSessionHasNoErrors();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'amount' => '50.00',
        'transaction_date' => '2026-06-10',
        'description' => 'On opening date expense',
    ])->assertSessionHasNoErrors();

    $response = $this->actingAs($user)->get(route('dashboard', [
        'period' => 'custom',
        'from' => '2026-06-10',
        'to' => '2026-06-10',
    ]));

    $response->assertOk();
    $response->assertSee('Rp 100');
    $response->assertSee('Rp 50');
});

test('rejects archived or another users account when creating a transaction', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    $bank->update(['archived_at' => now()]);

    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $bank->id,
        'category_id' => $expense->id,
        'amount' => '10.00',
        'transaction_date' => '2026-02-01',
    ])->assertSessionHasErrors([
        'account_id' => 'Akun tidak valid atau sudah diarsipkan.',
    ]);

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $other->accounts()->value('id'),
        'category_id' => $expense->id,
        'amount' => '10.00',
        'transaction_date' => '2026-02-01',
    ])->assertSessionHasErrors([
        'account_id' => 'Akun tidak valid atau sudah diarsipkan.',
    ]);

    expect($user->transactions()->count())->toBe(0);

    $this->actingAs($user)
        ->get(route('transactions.create'))
        ->assertOk()
        ->assertSee('Kas')
        ->assertDontSee('>Bank<', false);
});

test('can keep an archived account on edit but cannot move the transaction to a different archived account', function () {
    $user = User::factory()->create();

    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    $wallet = Account::factory()->for($user)->create([
        'name' => 'Dompet',
        'type' => 'ewallet',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $transaction = Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $expense->id,
        'amount' => '12.00',
        'transaction_date' => '2026-02-01',
    ]);

    $bank->update(['archived_at' => now()]);
    $wallet->update(['archived_at' => now()]);

    $this->actingAs($user)->put(route('transactions.update', $transaction), [
        'type' => 'expense',
        'account_id' => $wallet->id,
        'category_id' => $expense->id,
        'amount' => '12.00',
        'transaction_date' => '2026-02-01',
    ])->assertSessionHasErrors('account_id');

    $this->actingAs($user)->put(route('transactions.update', $transaction), [
        'type' => 'expense',
        'account_id' => $bank->id,
        'category_id' => $expense->id,
        'amount' => '18.00',
        'transaction_date' => '2026-02-01',
    ])->assertSessionHasNoErrors();

    expect($transaction->fresh()->amount)->toBe('18.00')
        ->and($transaction->fresh()->account_id)->toBe($bank->id);
});

test('filters search sort and paginates transactions together', function () {
    $user = User::factory()->create();
    $cash = $user->accounts()->first();

    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    $income = $user->categories()->where('type', 'income')->where('is_active', true)->first();
    $expense = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'title' => 'Sewa',
        'description' => 'Kontrak',
        'amount' => '20.00',
        'transaction_date' => '2026-03-04',
    ]);

    Transaction::factory()->for($user)->create([
        'account_id' => $bank->id,
        'category_id' => $expense->id,
        'title' => 'Sewa bank',
        'description' => 'Bukan kas',
        'amount' => '20.00',
        'transaction_date' => '2026-03-04',
    ]);

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $income->id,
        'title' => 'Gaji',
        'description' => 'Masuk',
        'amount' => '100.00',
        'transaction_date' => '2026-03-04',
    ]);

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'title' => 'Kecil',
        'description' => 'Urutan kecil',
        'amount' => '10.00',
        'transaction_date' => '2026-01-02',
    ]);

    Transaction::factory()->for($user)->create([
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'title' => 'Besar',
        'description' => 'Urutan besar',
        'amount' => '90.00',
        'transaction_date' => '2026-01-03',
    ]);

    $filtered = $this->actingAs($user)->get(route('transactions.index', [
        'q' => 'Sewa',
        'account_id' => $cash->id,
        'category_id' => $expense->id,
        'type' => 'expense',
        'from' => '2026-03-01',
        'to' => '2026-03-31',
    ]));

    $filtered->assertOk();
    $filtered->assertSee('Kontrak');
    $filtered->assertDontSee('Bukan kas');
    $filtered->assertDontSee('Masuk');

    $this->actingAs($user)
        ->get(route('transactions.index', ['sort' => 'amount', 'direction' => 'asc']))
        ->assertOk()
        ->assertSeeInOrder(['Urutan kecil', 'Urutan besar']);

    foreach (range(1, 16) as $number) {
        Transaction::factory()->for($user)->create([
            'account_id' => $cash->id,
            'category_id' => $expense->id,
            'description' => 'Item '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            'transaction_date' => '2026-04-01',
            'amount' => '10.00',
        ]);
    }

    $page = $this->actingAs($user)->get(route('transactions.index', [
        'q' => 'Item',
        'page' => 2,
    ]));

    $page->assertOk();
    $page->assertSee('Item 01');
    $page->assertDontSee('Item 16');
    $page->assertSee('q=Item', false);
});

test('renders the transaction list in English', function () {
    $user = User::factory()->create();

    $user->update(['locale' => 'en']);

    $this->actingAs($user)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertSee('Transactions')
        ->assertSee('Search');
});
