<?php

namespace App\Observers;

use App\Models\Category;
use App\Models\User;

class UserObserver
{
    /**
     * @return list<array{name: string, type: string}>
     */
    public static function defaultCategories(): array
    {
        return [
            ['name' => 'Gaji', 'type' => 'income'],
            ['name' => 'Bonus', 'type' => 'income'],
            ['name' => 'Lainnya', 'type' => 'income'],
            ['name' => 'Makanan', 'type' => 'expense'],
            ['name' => 'Transportasi', 'type' => 'expense'],
            ['name' => 'Tagihan', 'type' => 'expense'],
            ['name' => 'Belanja', 'type' => 'expense'],
            ['name' => 'Lainnya', 'type' => 'expense'],
        ];
    }

    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        self::ensureDefaultCategories($user);
    }

    public static function ensureDefaultCategories(User $user): void
    {
        $existingKeys = $user->categories()
            ->get(['type', 'name'])
            ->map(fn (Category $category): string => $category->type.':'.mb_strtolower(trim($category->name)))
            ->all();

        $missing = array_values(array_filter(
            self::defaultCategories(),
            fn (array $category): bool => ! in_array(
                $category['type'].':'.mb_strtolower($category['name']),
                $existingKeys,
                true
            )
        ));

        if ($missing !== []) {
            $user->categories()->createMany($missing);
        }
    }
}
