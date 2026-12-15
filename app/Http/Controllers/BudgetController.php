<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetRequest;
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Budget::class);

        $user = $this->currentUser($request);
        $now = now('Asia/Jakarta');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('user_id', $user->id)),
            ],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ], [
            'category_id.integer' => __('budgets.validation.category_invalid'),
            'category_id.exists' => __('budgets.validation.category_invalid'),
            'month.integer' => __('budgets.validation.month_invalid'),
            'month.between' => __('budgets.validation.month_invalid'),
            'year.integer' => __('budgets.validation.year_invalid'),
            'year.between' => __('budgets.validation.year_invalid'),
        ]);

        $month = (int) ($filters['month'] ?? $now->month);
        $year = (int) ($filters['year'] ?? $now->year);
        $categoryId = isset($filters['category_id']) ? (int) $filters['category_id'] : null;
        $search = trim((string) ($filters['q'] ?? ''));
        $like = $search === '' ? null : '%'.addcslashes($search, '%_\\').'%';

        $current = $this->periodQuery($user, $categoryId, $like)
            ->where('year', $year)
            ->where('month', $month)
            ->orderBy('id')
            ->get();

        $history = $this->periodQuery($user, $categoryId, $like)
            ->where(function ($query) use ($year, $month): void {
                $query->where('year', '<', $year)
                    ->orWhere(function ($query) use ($year, $month): void {
                        $query->where('year', $year)->where('month', '<', $month);
                    });
            })
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderBy('id')
            ->get();

        $rows = $this->present($current);
        $historyRows = $this->present($history);

        return view('budgets.index', [
            'rows' => $rows,
            'historyRows' => $historyRows,
            'totals' => $this->totals($rows),
            'month' => $month,
            'year' => $year,
            'periodLabel' => Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta')->translatedFormat('F Y'),
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId === null ? '' : (string) $categoryId,
            ],
            'categories' => $user->categories()->where('type', 'expense')->orderBy('name')->get(),
            'monthOptions' => $this->monthOptions(),
            'yearOptions' => $this->yearOptions($now->year, $year),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Budget::class);

        $user = $this->currentUser($request);
        $now = now('Asia/Jakarta');

        return view('budgets.create', [
            'budget' => new Budget([
                'year' => (int) old('year', $request->integer('year') ?: $now->year),
                'month' => (int) old('month', $request->integer('month') ?: $now->month),
                'amount' => old('amount'),
            ]),
            'categories' => $user->categories()->where('type', 'expense')->where('is_active', true)->orderBy('name')->get(),
            'monthOptions' => $this->monthOptions(),
            'yearOptions' => $this->yearOptions($now->year, $now->year),
        ]);
    }

    public function store(BudgetRequest $request): RedirectResponse
    {
        $budget = $this->currentUser($request)->budgets()->create($request->safe()->only([
            'category_id',
            'year',
            'month',
            'amount',
        ]));

        return redirect()
            ->route('budgets.index', ['year' => $budget->year, 'month' => $budget->month])
            ->with('success', __('budgets.created'));
    }

    public function show(Budget $budget): View
    {
        Gate::authorize('view', $budget);

        $budget->load('category');
        $spent = Budget::spentCentsFor($budget->user_id, collect([$budget]));
        $usage = $budget->usage($spent[$budget->id] ?? 0);
        $start = $budget->periodStart()->toDateString();
        $end = $budget->periodEnd()->toDateString();

        $transactions = Transaction::query()
            ->with('account')
            ->join('categories', function ($join) use ($budget): void {
                $join->on('categories.id', '=', 'transactions.category_id')
                    ->where('categories.user_id', '=', $budget->user_id)
                    ->where('categories.type', '=', 'expense');
            })
            ->where('transactions.user_id', $budget->user_id)
            ->where('transactions.category_id', $budget->category_id)
            ->whereDate('transactions.transaction_date', '>=', $start)
            ->whereDate('transactions.transaction_date', '<=', $end)
            ->orderByDesc('transactions.transaction_date')
            ->orderByDesc('transactions.id')
            ->select('transactions.*')
            ->get();

        return view('budgets.show', [
            'budget' => $budget,
            'usage' => $usage,
            'transactions' => $transactions,
            'periodLabel' => $budget->periodStart()->translatedFormat('F Y'),
        ]);
    }

    public function edit(Budget $budget): View
    {
        Gate::authorize('update', $budget);

        $user = $budget->user;
        $categories = $user->categories()
            ->where('type', 'expense')
            ->where(function ($query) use ($budget): void {
                $query->where('is_active', true)->orWhere('id', $budget->category_id);
            })
            ->orderBy('name')
            ->get();

        return view('budgets.edit', [
            'budget' => $budget,
            'categories' => $categories,
            'monthOptions' => $this->monthOptions(),
            'yearOptions' => $this->yearOptions((int) now('Asia/Jakarta')->year, $budget->year),
        ]);
    }

    public function update(BudgetRequest $request, Budget $budget): RedirectResponse
    {
        $budget->update($request->safe()->only([
            'category_id',
            'year',
            'month',
            'amount',
        ]));

        return redirect()
            ->route('budgets.show', $budget)
            ->with('success', __('budgets.updated'));
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        Gate::authorize('delete', $budget);

        $year = $budget->year;
        $month = $budget->month;
        $budget->delete();

        return redirect()
            ->route('budgets.index', ['year' => $year, 'month' => $month])
            ->with('success', __('budgets.deleted'));
    }

    private function currentUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    /**
     * @return HasMany<Budget, User>
     */
    private function periodQuery(User $user, ?int $categoryId, ?string $like): HasMany
    {
        return $user->budgets()
            ->with('category')
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($like, function ($query) use ($like): void {
                $query->whereHas('category', fn ($category) => $category->where('name', 'like', $like));
            });
    }

    /**
     * @param  Collection<int, Budget>  $budgets
     * @return list<array{budget: Budget, usage: array{spent: string, remaining: string, percent: int, bar: int, status: string, warning: string|null}}>
     */
    private function present(Collection $budgets): array
    {
        if ($budgets->isEmpty()) {
            return [];
        }

        $spent = Budget::spentCentsFor($budgets->first()->user_id, $budgets);
        $rows = [];

        foreach ($budgets as $budget) {
            $rows[] = [
                'budget' => $budget,
                'usage' => $budget->usage($spent[$budget->id] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array{budget: Budget, usage: array{spent: string, remaining: string, percent: int, bar: int, status: string, warning: string|null}}>  $rows
     * @return array{amount: string, spent: string, remaining: string}
     */
    private function totals(array $rows): array
    {
        $amount = 0;
        $spent = 0;

        foreach ($rows as $row) {
            $amount += Rupiah::toCents($row['budget']->amount);
            $spent += Rupiah::toCents($row['usage']['spent']);
        }

        return [
            'amount' => Rupiah::fromCents($amount),
            'spent' => Rupiah::fromCents($spent),
            'remaining' => Rupiah::fromCents($amount - $spent),
        ];
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function monthOptions(): array
    {
        $options = [];

        for ($month = 1; $month <= 12; $month++) {
            $options[] = [
                'value' => $month,
                'label' => Carbon::create(2026, $month, 1, 0, 0, 0, 'Asia/Jakarta')->translatedFormat('F'),
            ];
        }

        return $options;
    }

    /**
     * @return list<int>
     */
    private function yearOptions(int $currentYear, int $selectedYear): array
    {
        $years = range($currentYear - 5, $currentYear + 1);
        $years[] = $selectedYear;

        $years = array_values(array_unique($years));
        sort($years);

        return $years;
    }
}
