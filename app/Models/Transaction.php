<?php

namespace App\Models;

use App\Observers\UserObserver;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    protected $fillable = [
        'account_id',
        'category_id',
        'amount',
        'title',
        'description',
        'transaction_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'date',
        'account_id' => 'integer',
        'category_id' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction): void {
            if ($transaction->user_id === null) {
                return;
            }

            $owner = $transaction->relationLoaded('user') && $transaction->user instanceof User
                ? $transaction->user
                : User::query()->find($transaction->user_id);

            if (! $owner instanceof User) {
                return;
            }

            if ($transaction->account_id === null) {
                $account = $owner->accounts()->active()->orderBy('id')->first();

                if (! $account instanceof Account) {
                    $account = UserObserver::ensureDefaultCashAccount($owner);
                }

                if ($account->archived_at !== null) {
                    throw ValidationException::withMessages([
                        'account_id' => __('accounts.validation.archived'),
                    ]);
                }

                $transaction->account_id = $account->id;

                return;
            }

            $account = Account::query()
                ->whereKey($transaction->account_id)
                ->whereBelongsTo($owner)
                ->first();

            if ($account instanceof Account && $account->archived_at !== null) {
                throw ValidationException::withMessages([
                    'account_id' => __('accounts.validation.archived'),
                ]);
            }
        });
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        $query = parent::resolveRouteBindingQuery($query, $value, $field);

        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('0 = 1');
        }

        return $query->whereBelongsTo($user);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
