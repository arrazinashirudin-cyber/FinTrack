<?php

use App\Models\Account;
use App\Models\Transfer;
use App\Models\User;
use App\Support\Rupiah;

function transferAccounts(User $user): array
{
    $cash = $user->accounts()->first();
    $cash->update([
        'opening_balance' => '100.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $bank = Account::factory()->for($user)->create([
        'name' => 'Bank',
        'type' => 'bank',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);

    return [$cash, $bank];
}

test('redirects guests away from transfer pages', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'index' => ['GET', '/transfers'],
    'create' => ['GET', '/transfers/create'],
    'store' => ['POST', '/transfers'],
    'show' => ['GET', '/transfers/1'],
    'edit' => ['GET', '/transfers/1/edit'],
    'update' => ['PUT', '/transfers/1'],
    'destroy' => ['DELETE', '/transfers/1'],
]);

test('stores a transfer between the users accounts and keeps it out of income', function () {
    $user = User::factory()->create();
    [$cash, $bank] = transferAccounts($user);

    $response = $this->actingAs($user)->post(route('transfers.store'), [
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '25.50',
        'title' => '  Pindah dana  ',
        'description' => 'Ke bank',
        'transfer_date' => '2026-03-01',
        'user_id' => 999,
    ]);

    $transfer = $user->transfers()->first();

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('transfers.index'))
        ->assertSessionHas('success', __('transfers.created'));

    expect($transfer)->not->toBeNull()
        ->and($transfer->user_id)->toBe($user->id)
        ->and($transfer->title)->toBe('Pindah dana')
        ->and($transfer->amount)->toBe('25.50')
        ->and($cash->fresh()->runningBalance())->toBe('74.50')
        ->and($bank->fresh()->runningBalance())->toBe('25.50');

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Rp 0')
        ->assertDontSee('Pindah dana');

    $this->actingAs($user)->get(route('accounts.show', $cash))
        ->assertOk()
        ->assertSee('Pindah dana')
        ->assertSee(__('accounts.kinds.transfer_out'));

    $this->actingAs($user)->get(route('accounts.show', $bank))
        ->assertOk()
        ->assertSee(__('accounts.kinds.transfer_in'));

    $this->actingAs($user)->get(route('transfers.show', $transfer))
        ->assertOk()
        ->assertSee('Pindah dana')
        ->assertSee('Ke bank')
        ->assertSee('Kas')
        ->assertSee('Bank')
        ->assertSee(Rupiah::format('25.50'));
});

test('rejects the same account, archived accounts, another users account, and invalid amounts', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    [$cash, $bank] = transferAccounts($user);
    $bank->update(['archived_at' => now()]);

    $payload = [
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '10.00',
        'title' => 'Pindah',
        'transfer_date' => '2026-03-01',
    ];

    $this->actingAs($user)->post(route('transfers.store'), array_merge($payload, [
        'to_account_id' => $cash->id,
    ]))->assertSessionHasErrors([
        'from_account_id' => 'Akun asal dan akun tujuan harus berbeda.',
    ]);

    $this->actingAs($user)->post(route('transfers.store'), $payload)->assertSessionHasErrors([
        'to_account_id' => 'Akun tidak valid, sudah diarsipkan, atau bukan milikmu.',
    ]);

    $this->actingAs($user)->post(route('transfers.store'), array_merge($payload, [
        'to_account_id' => $other->accounts()->value('id'),
    ]))->assertSessionHasErrors('to_account_id');

    $this->actingAs($user)->post(route('transfers.store'), array_merge($payload, [
        'to_account_id' => Account::factory()->for($user)->create([
            'name' => 'Dompet',
            'opening_balance_date' => '2026-01-01',
        ])->id,
        'amount' => '10.555',
    ]))->assertSessionHasErrors([
        'amount' => 'Nominal maksimal memiliki 2 angka di belakang koma.',
    ]);

    expect($user->transfers()->count())->toBe(0);
});

test('asks for confirmation before a transfer that makes the source balance negative', function () {
    $user = User::factory()->create();
    [$cash, $bank] = transferAccounts($user);
    $cash->update(['opening_balance' => '0.00']);
    $payload = [
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '40.00',
        'title' => 'Melebihi saldo',
        'transfer_date' => '2026-03-02',
    ];

    $this->actingAs($user)
        ->from(route('transfers.create'))
        ->post(route('transfers.store'), $payload)
        ->assertRedirect(route('transfers.create'))
        ->assertSessionHas('transfer_warning', __('transfers.negative_warning', [
            'balance' => Rupiah::format('-40.00'),
        ]));

    expect($user->transfers()->count())->toBe(0);

    $this->actingAs($user)
        ->get(route('transfers.create'))
        ->assertOk()
        ->assertSee(__('transfers.confirm_save'));

    $this->actingAs($user)->post(route('transfers.store'), array_merge($payload, [
        'confirm_negative' => '1',
    ]))->assertSessionHasNoErrors()->assertRedirect(route('transfers.index'));

    expect($cash->fresh()->runningBalance())->toBe('-40.00')
        ->and($bank->fresh()->runningBalance())->toBe('40.00');
});

test('does not change the running balance when the transfer is before the opening date', function () {
    $user = User::factory()->create();
    [$cash, $bank] = transferAccounts($user);
    $cash->update(['opening_balance' => '1000.00', 'opening_balance_date' => '2026-06-10']);
    $bank->update(['opening_balance_date' => '2026-06-10']);

    $this->actingAs($user)->post(route('transfers.store'), [
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '500.00',
        'title' => 'Sebelum saldo awal',
        'transfer_date' => '2026-06-09',
    ])->assertSessionHasNoErrors();

    expect($cash->fresh()->runningBalance())->toBe('1000.00')
        ->and($bank->fresh()->runningBalance())->toBe('0.00');
});

test('updates and deletes a transfer and refreshes both balances', function () {
    $user = User::factory()->create();
    [$cash, $bank] = transferAccounts($user);
    $cash->update(['opening_balance' => '0.00']);
    $wallet = Account::factory()->for($user)->create([
        'name' => 'Dompet',
        'type' => 'ewallet',
        'opening_balance' => '0.00',
        'opening_balance_date' => '2026-01-01',
    ]);
    $transfer = $user->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '10.00',
        'title' => 'Awal',
        'transfer_date' => '2026-02-01',
    ]);

    $this->actingAs($user)->put(route('transfers.update', $transfer), [
        'from_account_id' => $cash->id,
        'to_account_id' => $wallet->id,
        'amount' => '15.00',
        'title' => 'Diubah',
        'transfer_date' => '2026-02-02',
        'confirm_negative' => '1',
    ])->assertSessionHasNoErrors();

    expect($transfer->fresh()->to_account_id)->toBe($wallet->id)
        ->and($transfer->fresh()->amount)->toBe('15.00')
        ->and($cash->fresh()->runningBalance())->toBe('-15.00')
        ->and($bank->fresh()->runningBalance())->toBe('0.00')
        ->and($wallet->fresh()->runningBalance())->toBe('15.00');

    $this->actingAs($user)->delete(route('transfers.destroy', $transfer))
        ->assertRedirect(route('transfers.index'))
        ->assertSessionHas('success', __('transfers.deleted'));

    expect(Transfer::query()->find($transfer->id))->toBeNull()
        ->and($cash->fresh()->runningBalance())->toBe('0.00')
        ->and($wallet->fresh()->runningBalance())->toBe('0.00');
});

test('returns not found for another users transfer', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    [$cash, $bank] = transferAccounts($owner);
    $transfer = $owner->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '5.00',
        'title' => 'Milik orang lain',
        'transfer_date' => '2026-02-01',
    ]);

    $this->actingAs($other)->get(route('transfers.show', $transfer))->assertNotFound();
    $this->actingAs($other)->put(route('transfers.update', $transfer), [
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '1.00',
        'title' => 'Direbut',
        'transfer_date' => '2026-02-01',
    ])->assertNotFound();
    $this->actingAs($other)->delete(route('transfers.destroy', $transfer))->assertNotFound();

    expect($transfer->fresh()->title)->toBe('Milik orang lain');
    $this->actingAs($other)->get(route('transfers.index'))->assertOk()->assertDontSee('Milik orang lain');
});

test('filters transfers by search and period and keeps the query on the next page', function () {
    $user = User::factory()->create();
    [$cash, $bank] = transferAccounts($user);

    $user->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '8.00',
        'title' => 'Maret',
        'description' => 'Dalam periode',
        'transfer_date' => '2026-03-05',
    ]);
    $user->transfers()->create([
        'from_account_id' => $cash->id,
        'to_account_id' => $bank->id,
        'amount' => '9.00',
        'title' => 'Mei',
        'description' => 'Di luar periode',
        'transfer_date' => '2026-05-05',
    ]);

    $this->actingAs($user)->get(route('transfers.index', [
        'q' => 'Maret',
        'from' => '2026-03-01',
        'to' => '2026-03-31',
    ]))->assertOk()
        ->assertSee('Dalam periode')
        ->assertDontSee('Di luar periode');

    foreach (range(1, 16) as $number) {
        $user->transfers()->create([
            'from_account_id' => $cash->id,
            'to_account_id' => $bank->id,
            'amount' => '1.00',
            'title' => 'Item '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            'transfer_date' => '2026-04-01',
        ]);
    }

    $this->actingAs($user)->get(route('transfers.index', [
        'q' => 'Item',
        'page' => 2,
    ]))->assertOk()
        ->assertSee('Item 01')
        ->assertDontSee('Item 16')
        ->assertSee('q=Item', false);
});

test('renders the transfer list in English', function () {
    $user = User::factory()->create();
    $user->update(['locale' => 'en']);
    app()->setLocale('en');

    $this->actingAs($user)->get(route('transfers.index'))
        ->assertOk()
        ->assertSee('Transfers')
        ->assertSee('Search');
});
