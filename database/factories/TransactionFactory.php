<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'amount' => '10000.00',
            'description' => 'Catatan uji',
            'transaction_date' => '2026-12-01',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Transaction $transaction): void {
            if ($transaction->user_id === null) {
                $transaction->user()->associate(User::factory()->create());
            }

            if ($transaction->category_id === null) {
                $transaction->category_id = $transaction->user
                    ->categories()
                    ->where('type', 'expense')
                    ->where('is_active', true)
                    ->value('id');
            }

            if ($transaction->account_id === null) {
                $transaction->account_id = $transaction->user
                    ->accounts()
                    ->orderBy('id')
                    ->value('id');
            }
        });
    }
}
