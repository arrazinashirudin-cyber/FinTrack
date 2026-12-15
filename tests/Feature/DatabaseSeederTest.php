<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('database seeder creates test user with eight default categories without duplicating on repeated runs', function () {
    $this->seed(DatabaseSeeder::class);

    $user = User::query()->where('email', 'test@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->categories()->count())->toBe(8)
        ->and($user->categories()->where('type', 'income')->pluck('name')->all())
        ->toEqualCanonicalizing(['Gaji', 'Bonus', 'Lainnya'])
        ->and($user->categories()->where('type', 'expense')->pluck('name')->all())
        ->toEqualCanonicalizing(['Makanan', 'Transportasi', 'Tagihan', 'Belanja', 'Lainnya']);

    // Menjalankan seeder ulang tidak boleh gagal ataupun menggandakan kategori
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('email', 'test@example.com')->count())->toBe(1)
        ->and($user->fresh()->categories()->count())->toBe(8);
});

test('database seeder populates missing default categories for existing seeded user without duplicating', function () {
    $user = User::withoutEvents(fn () => User::factory()->create([
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]));

    expect($user->categories()->count())->toBe(0);

    $this->seed(DatabaseSeeder::class);

    expect($user->fresh()->categories()->count())->toBe(8);

    $this->seed(DatabaseSeeder::class);

    expect($user->fresh()->categories()->count())->toBe(8);
});
