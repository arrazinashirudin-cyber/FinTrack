<?php 
namespace App\Observers;

use App\Models\User;

class UserObserver
{
    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        $categories = [
            [
                'name' => 'Gaji',
                'type' => 'income',
            ],
            [
                'name' => 'Bonus',
                'type' => 'income',
            ],
            [
                'name' => 'Lainnya',
                'type' => 'income',
            ],
            [
                'name' => 'Makanan',
                'type' => 'expense',
            ],
            [
                'name' => 'Transportasi',
                'type' => 'expense',
            ],
            [
                'name' => 'Tagihan',
                'type' => 'expense',
            ],
            [
                'name' => 'Belanja',
                'type' => 'expense',
            ],
            [
                'name' => 'Lainnya',
                'type' => 'expense',
            ],
        ];

        $user->categories()->createMany($categories);
    }
}
