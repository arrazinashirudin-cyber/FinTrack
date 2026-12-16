<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Transaction::class);

        $user = $this->currentUser($request);

        $rules = [
            'q' => ['nullable', 'string', 'max:100'],
            'account_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'type' => ['nullable', Rule::in(['income', 'expense'])],
            'period' => ['nullable', Rule::in(['all', 'today', 'week', 'month', 'last_month', 'year', 'custom'])],
            'from' => ['nullable', 'date', 'after_or_equal:2000-01-01'],
            'to' => ['nullable', 'date', 'after_or_equal:2000-01-01'],
            'amount_min' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999.99'],
            'amount_max' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999.99'],
            'sort' => ['nullable', Rule::in(['date', 'amount', 'newest', 'oldest', 'highest', 'lowest'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];

        if ($request->filled('from') && $request->filled('to')) {
            $rules['to'][] = 'after_or_equal:from';
        }

        $filters = $request->validate($rules, [
            'from.after_or_equal' => __('transactions.validation.date_min'),
            'to.after_or_equal' => __('transactions.validation.date_min'),
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $like = $search === '' ? null : '%'.addcslashes($search, '%_\\').'%';

        $period = $filters['period'] ?? (($filters['from'] ?? null) || ($filters['to'] ?? null) ? 'custom' : 'all');
        [$periodFrom, $periodTo] = $this->periodBounds($period, $filters['from'] ?? null, $filters['to'] ?? null);

        [$sortField, $sortDirection, $sortPreset] = $this->resolveSort($filters['sort'] ?? null, $filters['direction'] ?? null);

        $amountMin = $filters['amount_min'] ?? null;
        $amountMax = $filters['amount_max'] ?? null;

        $activeFilterCount = collect([
            $search !== '',
            ! empty($filters['account_id'] ?? null),
            ! empty($filters['category_id'] ?? null),
            ! empty($filters['type'] ?? null),
            $period !== 'all',
            $amountMin !== null && $amountMin !== '',
            $amountMax !== null && $amountMax !== '',
        ])->filter()->count();

        $transactions = $user->transactions()
            ->with(['category', 'account'])
            ->when($filters['account_id'] ?? null, fn ($query, $accountId) => $query->where('account_id', $accountId))
            ->when($filters['category_id'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['type'] ?? null, function ($query, string $type): void {
                $query->whereHas('category', fn ($category) => $category->where('type', $type));
            })
            ->when($periodFrom, fn ($query) => $query->whereDate('transaction_date', '>=', $periodFrom))
            ->when($periodTo, fn ($query) => $query->whereDate('transaction_date', '<=', $periodTo))
            ->when($amountMin !== null && $amountMin !== '', fn ($query) => $query->where('amount', '>=', $amountMin))
            ->when($amountMax !== null && $amountMax !== '', fn ($query) => $query->where('amount', '<=', $amountMax))
            ->when($like, function ($query) use ($like, $user): void {
                $query->where(function ($query) use ($like, $user): void {
                    $query->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('category', fn ($category) => $category->where('user_id', $user->id)->where('name', 'like', $like))
                        ->orWhereHas('account', fn ($account) => $account->where('user_id', $user->id)->where('name', 'like', $like));
                });
            })
            ->when($sortField === 'amount', function ($query) use ($sortDirection): void {
                $query->orderBy('amount', $sortDirection)->orderByDesc('id');
            }, function ($query) use ($sortDirection): void {
                $query->orderBy('transaction_date', $sortDirection)->orderBy('id', $sortDirection);
            })
            ->paginate(15)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'accounts' => $user->accounts()->orderBy('name')->get(['id', 'name']),
            'categories' => $user->categories()->orderBy('name')->get(['id', 'name', 'type']),
            'activeFilterCount' => $activeFilterCount,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'account_id' => (string) ($filters['account_id'] ?? ''),
                'category_id' => (string) ($filters['category_id'] ?? ''),
                'type' => $filters['type'] ?? '',
                'period' => $period,
                'from' => $period === 'custom' ? ($filters['from'] ?? '') : '',
                'to' => $period === 'custom' ? ($filters['to'] ?? '') : '',
                'amount_min' => $amountMin === null ? '' : (string) $amountMin,
                'amount_max' => $amountMax === null ? '' : (string) $amountMax,
                'sort' => $sortPreset,
                'direction' => $sortDirection,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Transaction::class);

        $user = $this->currentUser($request);
        $accounts = $this->availableAccounts($user);

        return view('transactions.create', [
            'categories' => $this->availableCategories($user),
            'accounts' => $accounts,
            'transaction' => new Transaction([
                'transaction_date' => now('Asia/Jakarta')->toDateString(),
                'account_id' => $accounts->first()?->id,
            ]),
            'selectedType' => old('type', 'expense'),
        ]);
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $this->currentUser($request)->transactions()->create($this->transactionAttributes($request));

        return redirect()
            ->route('transactions.index')
            ->with('success', __('transactions.created'));
    }

    public function show(Transaction $transaction): View
    {
        Gate::authorize('view', $transaction);

        $transaction->load(['category', 'account']);

        return view('transactions.show', [
            'transaction' => $transaction,
        ]);
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        Gate::authorize('update', $transaction);

        $transaction->load('category');

        return view('transactions.edit', [
            'categories' => $this->availableCategories($this->currentUser($request), $transaction),
            'accounts' => $this->availableAccounts($this->currentUser($request), $transaction),
            'transaction' => $transaction,
            'selectedType' => old('type', $transaction->category?->type ?? 'expense'),
        ]);
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $transaction->update($this->transactionAttributes($request));

        return redirect()
            ->route('transactions.index')
            ->with('success', __('transactions.updated'));
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $transaction->delete();

        return redirect()
            ->route('transactions.index')
            ->with('success', __('transactions.deleted'));
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function periodBounds(string $period, ?string $from, ?string $to): array
    {
        $now = now('Asia/Jakarta');

        return match ($period) {
            'today' => [$now->toDateString(), $now->toDateString()],
            'week' => [$now->copy()->startOfWeek(Carbon::MONDAY)->toDateString(), $now->copy()->endOfWeek(Carbon::MONDAY)->toDateString()],
            'month' => [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()],
            'last_month' => [$now->copy()->startOfMonth()->subMonth()->toDateString(), $now->copy()->startOfMonth()->subMonth()->endOfMonth()->toDateString()],
            'year' => [$now->copy()->startOfYear()->toDateString(), $now->copy()->endOfYear()->toDateString()],
            'custom' => [$from ?: null, $to ?: null],
            default => [null, null],
        };
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolveSort(?string $sort, ?string $direction): array
    {
        $direction ??= 'desc';

        return match ($sort) {
            'oldest' => ['date', 'asc', 'oldest'],
            'highest' => ['amount', 'desc', 'highest'],
            'lowest' => ['amount', 'asc', 'lowest'],
            'amount' => $direction === 'asc' ? ['amount', 'asc', 'lowest'] : ['amount', 'desc', 'highest'],
            'date' => $direction === 'asc' ? ['date', 'asc', 'oldest'] : ['date', 'desc', 'newest'],
            default => ['date', 'desc', 'newest'],
        };
    }

    /**
     * @return array{account_id: mixed, category_id: mixed, amount: mixed, title: mixed, description: mixed, transaction_date: mixed}
     */
    private function transactionAttributes(TransactionRequest $request): array
    {
        return $request->safe()->only([
            'account_id',
            'category_id',
            'amount',
            'title',
            'description',
            'transaction_date',
        ]);
    }

    /**
     * @return Collection<int, Category>
     */
    private function availableCategories(User $user, ?Transaction $transaction = null): Collection
    {
        return $user->categories()
            ->where(function ($query) use ($transaction): void {
                $query->where('is_active', true);

                if ($transaction?->category_id !== null) {
                    $query->orWhere('id', $transaction->category_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'is_active']);
    }

    /**
     * @return Collection<int, Account>
     */
    private function availableAccounts(User $user, ?Transaction $transaction = null): Collection
    {
        return $user->accounts()
            ->where(function ($query) use ($transaction): void {
                $query->whereNull('archived_at');

                if ($transaction?->account_id !== null) {
                    $query->orWhere('id', $transaction->account_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'archived_at']);
    }

    private function currentUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
