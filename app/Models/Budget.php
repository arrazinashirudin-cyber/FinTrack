<?php

namespace App\Models;

use App\Models\Account;
use App\Support\Rupiah;
use Database\Factories\BudgetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Budget extends Model
{
    /** @use HasFactory<BudgetFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id',
        'year',
        'month',
        'amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'year' => 'integer',
            'month' => 'integer',
            'amount' => 'decimal:2',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function periodStart(): Carbon
    {
        return Carbon::create($this->year, $this->month, 1, 0, 0, 0, 'Asia/Jakarta')->startOfDay();
    }

    public function periodEnd(): Carbon
    {
        return $this->periodStart()->endOfMonth();
    }

    /**
     * @param  Collection<int, Budget>  $budgets
     * @return array<int, int>
     */
    public static function spentCentsFor(int $userId, Collection $budgets): array
    {
        $spent = [];

        foreach ($budgets as $budget) {
            $spent[$budget->id] = 0;
        }

        if ($budgets->isEmpty()) {
            return $spent;
        }

        $start = null;
        $end = null;

        foreach ($budgets as $budget) {
            $periodStart = $budget->periodStart()->toDateString();
            $periodEnd = $budget->periodEnd()->toDateString();
            $start = $start === null || $periodStart < $start ? $periodStart : $start;
            $end = $end === null || $periodEnd > $end ? $periodEnd : $end;
        }

        $rows = Transaction::query()
            ->join('categories', function ($join) use ($userId): void {
                $join->on('categories.id', '=', 'transactions.category_id')
                    ->where('categories.user_id', '=', $userId)
                    ->where('categories.type', '=', 'expense');
            })
            ->join('accounts', 'accounts.id', '=', 'transactions.account_id')
            ->where('transactions.user_id', $userId)
            ->where('accounts.user_id', $userId)
            ->whereColumn('transactions.transaction_date', '>=', 'accounts.opening_balance_date')
            ->whereIn('transactions.category_id', $budgets->pluck('category_id')->unique()->all())
            ->whereDate('transactions.transaction_date', '>=', $start)
            ->whereDate('transactions.transaction_date', '<=', $end)
            ->get([
                'transactions.category_id',
                'transactions.transaction_date',
                'transactions.amount',
            ]);

        foreach ($budgets as $budget) {
            $periodStart = $budget->periodStart()->toDateString();
            $periodEnd = $budget->periodEnd()->toDateString();
            $cents = 0;

            foreach ($rows as $row) {
                $date = $row->transaction_date instanceof Carbon
                    ? $row->transaction_date->toDateString()
                    : substr((string) $row->transaction_date, 0, 10);

                if ((int) $row->category_id === $budget->category_id && $date >= $periodStart && $date <= $periodEnd) {
                    $cents += Rupiah::toCents($row->amount);
                }
            }

            $spent[$budget->id] = $cents;
        }

        return $spent;
    }

    /**
     * @return array{spent: string, remaining: string, percent: int, bar: int, status: string, warning: string|null}
     */
    public function usage(int $spentCents): array
    {
        $budgetCents = Rupiah::toCents($this->amount);
        $percent = $budgetCents === 0 ? 0 : (int) round(($spentCents * 100) / $budgetCents);
        $status = 'safe';
        $warning = null;

        if ($budgetCents > 0 && $spentCents >= $budgetCents) {
            $status = 'over';
            $warning = '100';
        } elseif ($budgetCents > 0 && ($spentCents * 100) >= ($budgetCents * 80)) {
            $status = 'near';
            $warning = '80';
        } elseif ($budgetCents > 0 && ($spentCents * 2) >= $budgetCents) {
            $warning = '50';
        }

        return [
            'spent' => Rupiah::fromCents($spentCents),
            'remaining' => Rupiah::fromCents($budgetCents - $spentCents),
            'percent' => $percent,
            'bar' => min(100, max($percent, $spentCents > 0 ? 1 : 0)),
            'status' => $status,
            'warning' => $warning,
        ];
    }
}
