<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    /**
     * @var list<string>
     */
    private array $periods = ['week', 'month', 'last_month', 'year', 'custom'];

    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $now = now('Asia/Jakarta');
        $requested = (string) $request->query('period', 'month');
        $periodError = null;
        $period = $requested;

        if (! in_array($period, $this->periods, true)) {
            $periodError = __('analytics.invalid_period');
            $period = 'month';
        }

        $request->validate($this->rules($user, $period), $this->messages());

        [$start, $end, $label] = $this->bounds($request, $period, $now);
        [$previousStart, $previousEnd, $previousLabel] = $this->previousBounds($start, $end, $period);

        $accountId = $request->filled('account_id') ? $request->integer('account_id') : null;
        $categoryId = $request->filled('category_id') ? $request->integer('category_id') : null;

        $current = $this->totals($user, $start, $end, $accountId, $categoryId);
        $previous = $this->totals($user, $previousStart, $previousEnd, $accountId, $categoryId);
        $incomeRows = $this->byCategory($user, $start, $end, 'income', $accountId, $categoryId);
        $expenseRows = $this->byCategory($user, $start, $end, 'expense', $accountId, $categoryId);
        $trend = $this->trend($user, $start, $end, $accountId, $categoryId);
        $accountRows = $this->accountRows($user, $start, $end, $accountId, $categoryId);

        $incomeCents = Rupiah::toCents($current['income']);
        $expenseCents = Rupiah::toCents($current['expense']);
        $netCents = $incomeCents - $expenseCents;
        $previousNetCents = Rupiah::toCents($previous['income']) - Rupiah::toCents($previous['expense']);

        return view('analytics.index', [
            'income' => $current['income'],
            'expense' => $current['expense'],
            'net' => Rupiah::fromCents($netCents),
            'previousIncome' => $previous['income'],
            'previousExpense' => $previous['expense'],
            'previousNet' => Rupiah::fromCents($previousNetCents),
            'incomeRows' => $incomeRows,
            'expenseRows' => $expenseRows,
            'trend' => $trend['points'],
            'trendGranularity' => $trend['granularity'],
            'accountRows' => $accountRows,
            'insights' => $this->insights(
                $incomeRows,
                $expenseRows,
                $accountRows,
                $incomeCents,
                $expenseCents,
                $netCents,
                $previousNetCents,
                $previousLabel,
            ),
            'hasFlow' => $incomeCents > 0 || $expenseCents > 0,
            'hasComparison' => $incomeCents > 0 || $expenseCents > 0 || Rupiah::toCents($previous['income']) > 0 || Rupiah::toCents($previous['expense']) > 0,
            'currentPeriodLabel' => $label,
            'previousPeriodLabel' => $previousLabel,
            'period' => $period,
            'periodError' => $periodError,
            'from' => $period === 'custom' ? (string) $request->query('from') : '',
            'to' => $period === 'custom' ? (string) $request->query('to') : '',
            'accountId' => $accountId === null ? '' : (string) $accountId,
            'categoryId' => $categoryId === null ? '' : (string) $categoryId,
            'filterAccounts' => $user->accounts()->orderBy('archived_at')->orderBy('name')->get(),
            'filterCategories' => $user->categories()->orderBy('type')->orderBy('name')->get(),
            'comparisonMax' => max($incomeCents, $expenseCents, Rupiah::toCents($previous['income']), Rupiah::toCents($previous['expense']), 1),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(User $user, string $period): array
    {
        $rules = [
            'account_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query->where('user_id', $user->id)),
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('user_id', $user->id)),
            ],
        ];

        if ($period === 'custom') {
            $rules['from'] = ['required', 'date', 'after_or_equal:2000-01-01'];
            $rules['to'] = ['required', 'date', 'after_or_equal:from'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'account_id.integer' => __('analytics.validation.account'),
            'account_id.exists' => __('analytics.validation.account'),
            'category_id.integer' => __('analytics.validation.category'),
            'category_id.exists' => __('analytics.validation.category'),
            'from.required' => __('analytics.validation.from_required'),
            'from.date' => __('analytics.validation.date'),
            'from.after_or_equal' => __('analytics.validation.date_min'),
            'to.required' => __('analytics.validation.to_required'),
            'to.date' => __('analytics.validation.date'),
            'to.after_or_equal' => __('analytics.validation.order'),
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function bounds(Request $request, string $period, Carbon $now): array
    {
        if ($period === 'week') {
            $start = $now->copy()->startOfWeek(Carbon::MONDAY);
            $end = $now->copy()->endOfWeek(Carbon::MONDAY);

            return [$start->toDateString(), $end->toDateString(), $start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y')];
        }

        if ($period === 'last_month') {
            $start = $now->copy()->startOfMonth()->subMonth();

            return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString(), $start->translatedFormat('F Y')];
        }

        if ($period === 'year') {
            return [$now->copy()->startOfYear()->toDateString(), $now->copy()->endOfYear()->toDateString(), $now->translatedFormat('Y')];
        }

        if ($period === 'custom') {
            $start = Carbon::parse((string) $request->query('from'), 'Asia/Jakarta');
            $end = Carbon::parse((string) $request->query('to'), 'Asia/Jakarta');

            return [$start->toDateString(), $end->toDateString(), $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y')];
        }

        return [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString(), $now->translatedFormat('F Y')];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function previousBounds(string $start, string $end, string $period): array
    {
        $startDate = Carbon::parse($start, 'Asia/Jakarta')->startOfDay();
        $endDate = Carbon::parse($end, 'Asia/Jakarta')->startOfDay();

        if ($period === 'week') {
            $previousStart = $startDate->copy()->subWeek();
            $previousEnd = $endDate->copy()->subWeek();

            return [$previousStart->toDateString(), $previousEnd->toDateString(), $previousStart->translatedFormat('d M').' – '.$previousEnd->translatedFormat('d M Y')];
        }

        if ($period === 'year') {
            $previousStart = $startDate->copy()->subYear()->startOfYear();
            $previousEnd = $previousStart->copy()->endOfYear();

            return [$previousStart->toDateString(), $previousEnd->toDateString(), $previousStart->translatedFormat('Y')];
        }

        if ($period === 'month' || $period === 'last_month') {
            $previousStart = $startDate->copy()->subMonth()->startOfMonth();
            $previousEnd = $previousStart->copy()->endOfMonth();

            return [$previousStart->toDateString(), $previousEnd->toDateString(), $previousStart->translatedFormat('F Y')];
        }

        $days = (int) round(abs($startDate->diffInDays($endDate))) + 1;
        $previousEnd = $startDate->copy()->subDay();
        $previousStart = $previousEnd->copy()->subDays($days - 1);

        return [$previousStart->toDateString(), $previousEnd->toDateString(), $previousStart->translatedFormat('d M Y').' – '.$previousEnd->translatedFormat('d M Y')];
    }

    /**
     * @return Builder<Transaction>
     */
    private function scoped(User $user, string $start, string $end, ?int $accountId, ?int $categoryId): Builder
    {
        return Transaction::query()
            ->join('categories', function ($join) use ($user): void {
                $join->on('categories.id', '=', 'transactions.category_id')
                    ->where('categories.user_id', '=', $user->id);
            })
            ->join('accounts', function ($join) use ($user): void {
                $join->on('accounts.id', '=', 'transactions.account_id')
                    ->where('accounts.user_id', '=', $user->id);
            })
            ->where('transactions.user_id', $user->id)
            ->whereColumn('transactions.transaction_date', '>=', 'accounts.opening_balance_date')
            ->whereDate('transactions.transaction_date', '>=', $start)
            ->whereDate('transactions.transaction_date', '<=', $end)
            ->when($accountId !== null, fn (Builder $query): Builder => $query->where('transactions.account_id', $accountId))
            ->when($categoryId !== null, fn (Builder $query): Builder => $query->where('transactions.category_id', $categoryId));
    }

    /**
     * @return array{income: string, expense: string}
     */
    private function totals(User $user, string $start, string $end, ?int $accountId, ?int $categoryId): array
    {
        $summary = $this->scoped($user, $start, $end, $accountId, $categoryId)
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'income' THEN transactions.amount ELSE 0 END), 0) AS total_income")
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'expense' THEN transactions.amount ELSE 0 END), 0) AS total_expense")
            ->first();

        return [
            'income' => Rupiah::fromCents(Rupiah::toCents($summary?->total_income ?? 0)),
            'expense' => Rupiah::fromCents(Rupiah::toCents($summary?->total_expense ?? 0)),
        ];
    }

    /**
     * @return Collection<int, object{name: string, total: string, percent: int}>
     */
    private function byCategory(User $user, string $start, string $end, string $type, ?int $accountId, ?int $categoryId): Collection
    {
        $rows = $this->scoped($user, $start, $end, $accountId, $categoryId)
            ->where('categories.type', $type)
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->select('categories.name')
            ->selectRaw('SUM(transactions.amount) as total')
            ->get();

        $max = $rows->max(fn ($row): int => Rupiah::toCents($row->total)) ?: 1;

        return $rows->map(function ($row) use ($max) {
            $cents = Rupiah::toCents($row->total);

            return (object) [
                'name' => $row->name,
                'total' => Rupiah::fromCents($cents),
                'percent' => $cents === 0 ? 0 : max(4, (int) round(($cents / $max) * 100)),
            ];
        });
    }

    /**
     * @return array{granularity: string, points: list<array{label: string, income: string, expense: string, incomePercent: int, expensePercent: int, tooltip: string}>}
     */
    private function trend(User $user, string $start, string $end, ?int $accountId, ?int $categoryId): array
    {
        $startDate = Carbon::parse($start, 'Asia/Jakarta')->startOfDay();
        $endDate = Carbon::parse($end, 'Asia/Jakarta')->startOfDay();
        $days = (int) round(abs($startDate->diffInDays($endDate))) + 1;
        $monthly = $days > 45;

        $rows = $this->scoped($user, $start, $end, $accountId, $categoryId)
            ->select('transactions.transaction_date')
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'income' THEN transactions.amount ELSE 0 END), 0) AS income_total")
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'expense' THEN transactions.amount ELSE 0 END), 0) AS expense_total")
            ->groupBy('transactions.transaction_date')
            ->get();

        /** @var array<string, array{income: int, expense: int}> $buckets */
        $buckets = [];

        foreach ($rows as $row) {
            $date = Carbon::parse((string) $row->transaction_date, 'Asia/Jakarta');
            $key = $monthly ? $date->format('Y-m') : $date->toDateString();
            $buckets[$key]['income'] = ($buckets[$key]['income'] ?? 0) + Rupiah::toCents($row->income_total);
            $buckets[$key]['expense'] = ($buckets[$key]['expense'] ?? 0) + Rupiah::toCents($row->expense_total);
        }

        $keys = [];
        $cursor = $monthly ? $startDate->copy()->startOfMonth() : $startDate->copy();
        $last = $monthly ? $endDate->copy()->startOfMonth() : $endDate->copy();

        while ($cursor->lessThanOrEqualTo($last)) {
            $keys[] = $monthly ? $cursor->format('Y-m') : $cursor->toDateString();
            $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        $max = 1;

        foreach ($keys as $key) {
            $max = max($max, $buckets[$key]['income'] ?? 0, $buckets[$key]['expense'] ?? 0);
        }

        $points = [];

        foreach ($keys as $key) {
            $income = $buckets[$key]['income'] ?? 0;
            $expense = $buckets[$key]['expense'] ?? 0;
            $labelDate = $monthly
                ? Carbon::createFromFormat('Y-m', $key, 'Asia/Jakarta')
                : Carbon::parse($key, 'Asia/Jakarta');
            $label = $monthly
                ? $labelDate->translatedFormat('M Y')
                : $labelDate->translatedFormat('d M');
            $incomeAmount = Rupiah::fromCents($income);
            $expenseAmount = Rupiah::fromCents($expense);

            $points[] = [
                'label' => $label,
                'income' => $incomeAmount,
                'expense' => $expenseAmount,
                'incomePercent' => $income === 0 ? 0 : max(4, (int) round(($income / $max) * 100)),
                'expensePercent' => $expense === 0 ? 0 : max(4, (int) round(($expense / $max) * 100)),
                'tooltip' => __('analytics.trend_tooltip', [
                    'label' => $label,
                    'income' => Rupiah::format($incomeAmount),
                    'expense' => Rupiah::format($expenseAmount),
                ]),
            ];
        }

        return [
            'granularity' => $monthly ? 'month' : 'day',
            'points' => $points,
        ];
    }

    /**
     * @return list<array{name: string, type: string, income: string, expense: string, net: string, incomePercent: int, expensePercent: int}>
     */
    private function accountRows(User $user, string $start, string $end, ?int $accountId, ?int $categoryId): array
    {
        $accounts = $user->accounts()->active()->orderBy('name')->get();

        if ($accountId !== null) {
            $accounts = $accounts->where('id', $accountId)->values();
        }

        $sums = $this->scoped($user, $start, $end, $accountId, $categoryId)
            ->select('transactions.account_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'income' THEN transactions.amount ELSE 0 END), 0) AS income_total")
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'expense' THEN transactions.amount ELSE 0 END), 0) AS expense_total")
            ->groupBy('transactions.account_id')
            ->get()
            ->keyBy('account_id');

        $rows = [];
        $max = 1;

        foreach ($accounts as $account) {
            $sum = $sums->get($account->id);
            $income = Rupiah::toCents($sum->income_total ?? 0);
            $expense = Rupiah::toCents($sum->expense_total ?? 0);
            $max = max($max, $income, $expense);
            $rows[] = [
                'name' => $account->name,
                'type' => $account->type,
                'incomeCents' => $income,
                'expenseCents' => $expense,
            ];
        }

        return array_map(function (array $row) use ($max): array {
            return [
                'name' => $row['name'],
                'type' => $row['type'],
                'income' => Rupiah::fromCents($row['incomeCents']),
                'expense' => Rupiah::fromCents($row['expenseCents']),
                'net' => Rupiah::fromCents($row['incomeCents'] - $row['expenseCents']),
                'incomePercent' => $row['incomeCents'] === 0 ? 0 : max(4, (int) round(($row['incomeCents'] / $max) * 100)),
                'expensePercent' => $row['expenseCents'] === 0 ? 0 : max(4, (int) round(($row['expenseCents'] / $max) * 100)),
            ];
        }, $rows);
    }

    /**
     * @param  Collection<int, object{name: string, total: string, percent: int}>  $incomeRows
     * @param  Collection<int, object{name: string, total: string, percent: int}>  $expenseRows
     * @param  list<array{name: string, type: string, income: string, expense: string, net: string, incomePercent: int, expensePercent: int}>  $accountRows
     * @return list<string>
     */
    private function insights(
        Collection $incomeRows,
        Collection $expenseRows,
        array $accountRows,
        int $incomeCents,
        int $expenseCents,
        int $netCents,
        int $previousNetCents,
        string $previousLabel,
    ): array {
        if ($incomeCents === 0 && $expenseCents === 0) {
            return [];
        }

        $insights = [
            __('analytics.insights.net', ['amount' => Rupiah::format(Rupiah::fromCents($netCents))]),
        ];

        if ($incomeRows->count() >= 2) {
            $top = $incomeRows->first();
            $insights[] = __('analytics.insights.top_income', [
                'name' => $top->name,
                'amount' => Rupiah::format($top->total),
            ]);
        }

        if ($expenseRows->count() >= 2) {
            $top = $expenseRows->first();
            $insights[] = __('analytics.insights.top_expense', [
                'name' => $top->name,
                'amount' => Rupiah::format($top->total),
            ]);
        }

        $spendingAccounts = array_values(array_filter(
            $accountRows,
            fn (array $row): bool => Rupiah::toCents($row['expense']) > 0,
        ));

        if (count($spendingAccounts) >= 2) {
            usort($spendingAccounts, fn (array $left, array $right): int => Rupiah::toCents($right['expense']) <=> Rupiah::toCents($left['expense']));
            $topAccount = $spendingAccounts[0];
            $insights[] = __('analytics.insights.top_account', [
                'name' => $topAccount['name'],
                'amount' => Rupiah::format($topAccount['expense']),
            ]);
        }

        $delta = $netCents - $previousNetCents;

        if ($delta > 0) {
            $insights[] = __('analytics.insights.net_up', [
                'delta' => Rupiah::format(Rupiah::fromCents($delta)),
                'period' => $previousLabel,
                'previous' => Rupiah::format(Rupiah::fromCents($previousNetCents)),
            ]);
        } elseif ($delta < 0) {
            $insights[] = __('analytics.insights.net_down', [
                'delta' => Rupiah::format(Rupiah::fromCents(abs($delta))),
                'period' => $previousLabel,
                'previous' => Rupiah::format(Rupiah::fromCents($previousNetCents)),
            ]);
        } else {
            $insights[] = __('analytics.insights.net_same', [
                'period' => $previousLabel,
                'amount' => Rupiah::format(Rupiah::fromCents($netCents)),
            ]);
        }

        return $insights;
    }
}
