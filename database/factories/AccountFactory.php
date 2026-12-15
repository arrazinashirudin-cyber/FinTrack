<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Tabungan',
            'type' => 'bank',
            'opening_balance' => '0.00',
            'opening_balance_date' => '2026-01-01',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Account $account): void {
            if ($account->user_id === null) {
                $account->user()->associate(User::factory()->create());
            }
        });
    }
}
