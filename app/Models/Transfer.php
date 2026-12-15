<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Transfer extends Model
{
    protected $fillable = [
        'from_account_id',
        'to_account_id',
        'amount',
        'title',
        'description',
        'transfer_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transfer_date' => 'date',
            'from_account_id' => 'integer',
            'to_account_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Transfer $transfer): void {
            foreach (['from_account_id' => $transfer->from_account_id, 'to_account_id' => $transfer->to_account_id] as $field => $accountId) {
                $account = Account::query()
                    ->whereKey($accountId)
                    ->where('user_id', $transfer->user_id)
                    ->first();

                if ($account instanceof Account && $account->archived_at !== null) {
                    throw ValidationException::withMessages([
                        $field => __('accounts.validation.archived'),
                    ]);
                }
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

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'from_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }
}
