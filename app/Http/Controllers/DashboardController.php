<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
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
            $periodError = __('dashboard.invalid_period');
            $period = 'month';
        }

        if ($period === 'custom') {
            $request->validate([
                'from' => ['required', 'date', 'after_or_equal:2000-01-01'],
                'to' => ['required', 'date', 'after_or_equal:from'],
            ], [
                'from.required' => __('dashboard.validation.from_required'),
                'from.date' => __('dashboard.validation.date'),
                'from.after_or_equal' => __('dashboard.validation.date_min'),
                'to.required' => __('dashboard.validation.to_required'),
                'to.date' => __('dashboard.validation.date'),
                'to.after_or_equal' => __('dashboard.validation.order'),
            ]);
        }

        [$start, $end, $label] = $this->bounds($request, $period, $now);

        $summary = Transaction::query()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->join('accounts', 'accounts.id', '=', 'transactions.account_id')
            ->where('transactions.user_id', $user->id)
            ->where('categories.user_id', $user->id)
            ->where('accounts.user_id', $user->id)
            ->whereColumn('transactions.transaction_date', '>=', 'accounts.opening_balance_date')
            ->whereDate('transactions.transaction_date', '>=', $start)
            ->whereDate('transactions.transaction_date', '<=', $end)
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'income' THEN transactions.amount ELSE 0 END), 0) AS total_income")
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'expense' THEN transactions.amount ELSE 0 END), 0) AS total_expense")
            ->first();

        $incomeCents = Rupiah::toCents($summary?->total_income ?? 0);
        $expenseCents = Rupiah::toCents($summary?->total_expense ?? 0);
        $income = Rupiah::fromCents($incomeCents);
        $expense = Rupiah::fromCents($expenseCents);
        $balance = Rupiah::fromCents($incomeCents - $expenseCents);

        $accounts = $user->accounts()->active()->orderBy('name')->get();
        $accountOverview = [];
        $totalCents = 0;

        foreach ($accounts as $account) {
            $accountBalance = $account->runningBalance();
            $accountOverview[] = [
                'account' => $account,
                'balance' => $accountBalance,
            ];
            $totalCents += Rupiah::toCents($accountBalance);
        }

        $spending = $this->spendingByCategory($user, $start, $end);
        $budgetSummary = $this->budgetSummary($user, $now);
        $chartMax = max($incomeCents, $expenseCents, 1);

        return view('dashboard', [
            'income' => $income,
            'expense' => $expense,
            'balance' => $balance,
            'totalBalance' => Rupiah::fromCents($totalCents),
            'accountOverview' => $accountOverview,
            'latestTransactions' => $user->transactions()
                ->with(['category', 'account'])
                ->whereDate('transaction_date', '>=', $start)
                ->whereDate('transaction_date', '<=', $end)
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'latestTransfers' => $user->transfers()
                ->with(['fromAccount', 'toAccount'])
                ->whereDate('transfer_date', '>=', $start)
                ->whereDate('transfer_date', '<=', $end)
                ->orderByDesc('transfer_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'spending' => $spending,
            'budgetSummary' => $budgetSummary,
            'incomePercent' => (int) round(($incomeCents / $chartMax) * 100),
            'expensePercent' => (int) round(($expenseCents / $chartMax) * 100),
            'hasFlow' => $incomeCents > 0 || $expenseCents > 0,
            'currentPeriodLabel' => $label,
            'period' => $period,
            'periodError' => $periodError,
            'from' => $period === 'custom' ? (string) $request->query('from') : '',
            'to' => $period === 'custom' ? (string) $request->query('to') : '',
        ]);
    }

    /**
     * @return array{
     *     monthLabel: string,
     *     month: int,
     *     year: int,
     *     hasBudgets: bool,
     *     total: string,
     *     spent: string,
     *     remaining: string,
     *     percent: int,
     *     bar: int,
     *     status: string,
     *     warning: string|null,
     *     overBudgetCount: int,
     *     topCategory: array{budget: Budget, usage: array{spent: string, remaining: string, percent: int, bar: int, status: string, warning: string|null}}|null,
     *     rows: list<array{budget: Budget, usage: array{spent: string, remaining: string, percent: int, bar: int, status: string, warning: string|null}}>
     * }
     */
    private function budgetSummary(User $user, Carbon $now): array
    {
        $budgets = $user->budgets()
            ->with('category')
            ->where('year', $now->year)
            ->where('month', $now->month)
            ->orderBy('id')
            ->get();

        $spentByBudget = Budget::spentCentsFor($user->id, $budgets);
        $budgetCents = 0;
        $spentCents = 0;
        $overBudgetCount = 0;
        $rows = [];

        foreach ($budgets as $budget) {
            $amount = Rupiah::toCents($budget->amount);
            $spent = $spentByBudget[$budget->id] ?? 0;
            $usage = $budget->usage($spent);

            $budgetCents += $amount;
            $spentCents += $spent;
            $overBudgetCount += $usage['status'] === 'over' ? 1 : 0;
            $rows[] = [
                'budget' => $budget,
                'usage' => $usage,
            ];
        }

        usort($rows, function (array $left, array $right): int {
            $percentComparison = $right['usage']['percent'] <=> $left['usage']['percent'];

            if ($percentComparison !== 0) {
                return $percentComparison;
            }

            return Rupiah::toCents($right['usage']['spent']) <=> Rupiah::toCents($left['usage']['spent']);
        });

        $usage = Budget::usageForCents($budgetCents, $spentCents);

        return [
            'monthLabel' => $now->copy()->startOfMonth()->translatedFormat('F Y'),
            'month' => $now->month,
            'year' => $now->year,
            'hasBudgets' => $budgets->isNotEmpty(),
            'total' => Rupiah::fromCents($budgetCents),
            'spent' => Rupiah::fromCents($spentCents),
            'remaining' => $usage['remaining'],
            'percent' => $usage['percent'],
            'bar' => $usage['bar'],
            'status' => $usage['status'],
            'warning' => $usage['warning'],
            'overBudgetCount' => $overBudgetCount,
            'topCategory' => $rows[0] ?? null,
            'rows' => $rows,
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
     * @return Collection<int, object{name: string, total: string, percent: int}>
     */
    private function spendingByCategory(User $user, string $start, string $end): Collection
    {
        $rows = Transaction::query()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->join('accounts', 'accounts.id', '=', 'transactions.account_id')
            ->where('transactions.user_id', $user->id)
            ->where('categories.user_id', $user->id)
            ->where('accounts.user_id', $user->id)
            ->whereColumn('transactions.transaction_date', '>=', 'accounts.opening_balance_date')
            ->where('categories.type', 'expense')
            ->whereDate('transactions.transaction_date', '>=', $start)
            ->whereDate('transactions.transaction_date', '<=', $end)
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
                'percent' => (int) round(($cents / $max) * 100),
            ];
        });
    }
}
