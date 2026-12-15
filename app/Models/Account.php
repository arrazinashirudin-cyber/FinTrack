<?php

namespace App\Models;

use App\Support\Rupiah;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'opening_balance',
        'opening_balance_date',
        'archived_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'opening_balance_date' => 'date',
            'archived_at' => 'datetime',
        ];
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

    /**
     * @param  Builder<Account>  $query
     * @return Builder<Account>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'from_account_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'to_account_id');
    }

    /**
     * Saldo pada awal opening_balance_date, ditambah aktivitas pada tanggal itu dan sesudahnya.
     */
    public function runningBalance(): string
    {
        $date = $this->opening_balance_date->toDateString();

        $summary = $this->transactions()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->whereDate('transactions.transaction_date', '>=', $date)
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'income' THEN transactions.amount ELSE 0 END), 0) AS income_total")
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'expense' THEN transactions.amount ELSE 0 END), 0) AS expense_total")
            ->first();

        $inbound = $this->incomingTransfers()
            ->whereDate('transfer_date', '>=', $date)
            ->sum('amount');

        $outbound = $this->outgoingTransfers()
            ->whereDate('transfer_date', '>=', $date)
            ->sum('amount');

        $cents = Rupiah::toCents($this->opening_balance)
            + Rupiah::toCents($summary?->income_total ?? 0)
            - Rupiah::toCents($summary?->expense_total ?? 0)
            + Rupiah::toCents($inbound)
            - Rupiah::toCents($outbound);

        return Rupiah::fromCents($cents);
    }
}
