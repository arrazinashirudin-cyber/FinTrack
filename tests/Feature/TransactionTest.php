<?php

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

test('stores a transaction for the signed in user and ignores a submitted user id', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $category = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $response = $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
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
        'category_id' => $category->id,
        'amount' => '10000',
        'transaction_date' => '2026-12-01',
        'description' => 'Makan',
    ], $overrides));

    $response->assertSessionHasErrors([$field => $message]);
    $this->assertDatabaseCount('transactions', 0);
})->with([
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

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
        'category_id' => $income->id,
        'amount' => '150000',
        'transaction_date' => '2026-12-02',
        'description' => 'Gaji Desember',
    ])->assertSessionHasNoErrors();

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'category_id' => $expense->id,
        'amount' => '40000',
        'transaction_date' => '2026-12-03',
        'description' => 'Makan siang',
    ])->assertSessionHasNoErrors();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('150.000');
    $response->assertSee('40.000');
    $response->assertSee('110.000');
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
