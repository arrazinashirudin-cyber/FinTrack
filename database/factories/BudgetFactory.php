<?php

namespace Database\Factories;

use App\Models\Budget;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'year' => 2026,
            'month' => 12,
            'amount' => '100000.00',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Budget $budget): void {
            if ($budget->user_id === null) {
                $budget->user()->associate(User::factory()->create());
            }

            if ($budget->category_id === null) {
                $budget->category_id = $budget->user
                    ->categories()
                    ->where('type', 'expense')
                    ->where('is_active', true)
                    ->value('id');
            }
        });
    }
}
