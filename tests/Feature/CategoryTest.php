<?php

use App\Models\Transaction;
use App\Models\User;

test('redirects guests to the login page for category routes', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'index' => ['GET', '/categories'],
    'create' => ['GET', '/categories/create'],
    'store' => ['POST', '/categories'],
    'edit' => ['GET', '/categories/1/edit'],
    'update' => ['PUT', '/categories/1'],
    'toggle' => ['PATCH', '/categories/1/toggle'],
    'destroy' => ['DELETE', '/categories/1'],
]);

test('lists only the signed in user categories separated by type with status', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $user->categories()->create([
        'name' => 'Investasi Khusus Saya',
        'type' => 'income',
        'is_active' => true,
    ]);
    $user->categories()->create([
        'name' => 'Langganan Lama',
        'type' => 'expense',
        'is_active' => false,
    ]);
    $other->categories()->create([
        'name' => 'Kategori Orang Lain',
        'type' => 'expense',
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->get(route('categories.index'));

    $response->assertOk();
    $response->assertSee('Kategori Pemasukan');
    $response->assertSee('Kategori Pengeluaran');
    $response->assertSee('Investasi Khusus Saya');
    $response->assertSee('Langganan Lama');
    $response->assertSee('Aktif');
    $response->assertSee('Nonaktif');
    $response->assertSee(route('categories.index'));
    $response->assertDontSee('Kategori Orang Lain');
});

test('stores a new category for the signed in user and ignores submitted user id', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $response = $this->actingAs($user)->post(route('categories.store'), [
        'type' => 'expense',
        'name' => '  Kesehatan  ',
        'user_id' => $other->id,
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success', 'Kategori berhasil ditambahkan.');

    $category = $user->categories()->where('name', 'Kesehatan')->first();

    expect($category)->not->toBeNull()
        ->and($category->user_id)->toBe($user->id)
        ->and($category->type)->toBe('expense')
        ->and($category->is_active)->toBeTrue();

    expect($other->categories()->where('name', 'Kesehatan')->exists())->toBeFalse();
});

test('allows the same category name across different types or different users', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->post(route('categories.store'), [
        'type' => 'income',
        'name' => 'Hadiah',
    ])->assertSessionHasNoErrors();

    $this->actingAs($user)->post(route('categories.store'), [
        'type' => 'expense',
        'name' => 'Hadiah',
    ])->assertSessionHasNoErrors();

    $this->actingAs($other)->post(route('categories.store'), [
        'type' => 'income',
        'name' => 'Hadiah',
    ])->assertSessionHasNoErrors();

    expect($user->categories()->where('name', 'Hadiah')->count())->toBe(2)
        ->and($other->categories()->where('name', 'Hadiah')->count())->toBe(1);
});

test('rejects duplicate category names case-insensitively for the same user and type', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('categories.store'), [
        'type' => 'expense',
        'name' => '  makanan ',
    ]);

    $response->assertSessionHasErrors([
        'name' => 'Nama kategori sudah ada untuk jenis transaksi ini.',
    ]);
});

test('rejects invalid category inputs', function (array $overrides, string $field, string $message) {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('categories.store'), array_merge([
        'type' => 'expense',
        'name' => 'Hiburan',
    ], $overrides));

    $response->assertSessionHasErrors([$field => $message]);
})->with([
    'missing name' => [['name' => '   '], 'name', 'Nama kategori wajib diisi.'],
    'name too long' => [['name' => str_repeat('a', 101)], 'name', 'Nama kategori maksimal 100 karakter.'],
    'missing type' => [['type' => ''], 'type', 'Jenis kategori wajib dipilih.'],
    'invalid type' => [['type' => 'transfer'], 'type', 'Jenis kategori harus pemasukan atau pengeluaran.'],
]);

test('updates a category name without altering type or existing transactions', function () {
    $user = User::factory()->create();
    $category = $user->categories()->where('type', 'expense')->where('name', 'Makanan')->first();
    $transaction = Transaction::factory()->for($user)->create([
        'category_id' => $category->id,
        'amount' => '35000.00',
        'description' => 'Makan siang',
    ]);

    $response = $this->actingAs($user)->put(route('categories.update', $category), [
        'name' => 'Kuliner',
        'type' => 'income',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success', 'Kategori berhasil diperbarui.');

    $category->refresh();
    $transaction->refresh();

    expect($category->name)->toBe('Kuliner')
        ->and($category->type)->toBe('expense')
        ->and($transaction->category_id)->toBe($category->id)
        ->and($transaction->amount)->toBe('35000.00');

    $this->actingAs($user)->get(route('transactions.index'))
        ->assertOk()
        ->assertSee('Kuliner')
        ->assertSee('Makan siang');
});

test('allows updating a category with its own name and rejects duplicate names on update', function () {
    $user = User::factory()->create();
    $makanan = $user->categories()->where('type', 'expense')->where('name', 'Makanan')->first();

    $this->actingAs($user)->put(route('categories.update', $makanan), [
        'name' => 'Makanan',
    ])->assertSessionHasNoErrors();

    $this->actingAs($user)->put(route('categories.update', $makanan), [
        'name' => 'belanja',
    ])->assertSessionHasErrors([
        'name' => 'Nama kategori sudah ada untuk jenis transaksi ini.',
    ]);
});

test('toggles a category between active and inactive and preserves historical transactions', function () {
    $user = User::factory()->create();
    $category = $user->categories()->where('type', 'expense')->where('name', 'Transportasi')->first();
    $transaction = Transaction::factory()->for($user)->create([
        'category_id' => $category->id,
        'amount' => '25000.00',
        'description' => 'Ojek',
    ]);

    $this->actingAs($user)->patch(route('categories.toggle', $category))
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success', 'Kategori berhasil dinonaktifkan.');

    expect($category->fresh()->is_active)->toBeFalse();

    // Tidak muncul pada form tambah transaksi baru dan ditolak saat store transaksi baru
    $createResponse = $this->actingAs($user)->get(route('transactions.create'));
    $createResponse->assertOk();
    $createResponse->assertDontSee('value="'.$category->id.'"', false);

    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'account_id' => $user->accounts()->value('id'),
        'category_id' => $category->id,
        'amount' => '15000',
        'transaction_date' => '2026-12-01',
    ])->assertSessionHasErrors('category_id');

    // Transaksi lama tetap aman tampil di daftar transaksi, dashboard, dan form edit transaksi
    $this->actingAs($user)->get(route('transactions.index'))
        ->assertOk()
        ->assertSee('Transportasi')
        ->assertSee('Ojek');

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Transportasi')
        ->assertSee('25.000');

    $this->actingAs($user)->get(route('transactions.edit', $transaction))
        ->assertOk()
        ->assertSee('Transportasi (nonaktif)');

    // Aktifkan kembali
    $this->actingAs($user)->patch(route('categories.toggle', $category))
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success', 'Kategori berhasil diaktifkan kembali.');

    expect($category->fresh()->is_active)->toBeTrue();

    $this->actingAs($user)->get(route('transactions.create'))
        ->assertOk()
        ->assertSee('value="'.$category->id.'"', false);
});

test('deletes an unused category permanently', function () {
    $user = User::factory()->create();
    $category = $user->categories()->create([
        'name' => 'Sementara',
        'type' => 'expense',
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->delete(route('categories.destroy', $category));

    $response
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success', 'Kategori berhasil dihapus.');

    $this->assertModelMissing($category);
});

test('rejects deleting a category that is still used by transactions', function () {
    $user = User::factory()->create();
    $category = $user->categories()->where('type', 'expense')->where('name', 'Belanja')->first();
    $transaction = Transaction::factory()->for($user)->create([
        'category_id' => $category->id,
        'description' => 'Kebutuhan bulanan',
    ]);

    $response = $this->actingAs($user)->delete(route('categories.destroy', $category));

    $response
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh transaksi. Nonaktifkan kategori jika tidak ingin menggunakannya lagi.');

    $this->assertModelExists($category);
    $this->assertModelExists($transaction);
});

test('returns 404 when another user requests a category', function (string $method, string $routeName) {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $category = $owner->categories()->create([
        'name' => 'Rahasia Pemilik',
        'type' => 'expense',
        'is_active' => true,
    ]);

    $this->actingAs($other)->call($method, route($routeName, $category), [
        'name' => 'Diubah Orang Lain',
    ])->assertNotFound();

    $this->assertModelExists($category);
    expect($category->fresh()->name)->toBe('Rahasia Pemilik');
})->with([
    'edit' => ['GET', 'categories.edit'],
    'update' => ['PUT', 'categories.update'],
    'toggle' => ['PATCH', 'categories.toggle'],
    'destroy' => ['DELETE', 'categories.destroy'],
]);
