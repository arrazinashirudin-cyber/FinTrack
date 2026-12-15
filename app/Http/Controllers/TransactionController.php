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
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Transaction::class);

        $user = $this->currentUser($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'account_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'type' => ['nullable', Rule::in(['income', 'expense'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'sort' => ['nullable', Rule::in(['date', 'amount'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $sort = $filters['sort'] ?? 'date';
        $direction = $filters['direction'] ?? 'desc';
        $like = $search === '' ? null : '%'.addcslashes($search, '%_\\').'%';

        $transactions = $user->transactions()
            ->with(['category', 'account'])
            ->when($filters['account_id'] ?? null, fn ($query, $accountId) => $query->where('account_id', $accountId))
            ->when($filters['category_id'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['type'] ?? null, function ($query, string $type): void {
                $query->whereHas('category', fn ($category) => $category->where('type', $type));
            })
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('transaction_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('transaction_date', '<=', $to))
            ->when($like, function ($query) use ($like): void {
                $query->where(function ($query) use ($like): void {
                    $query->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->when($sort === 'amount', function ($query) use ($direction): void {
                $query->orderBy('amount', $direction)->orderByDesc('id');
            }, function ($query) use ($direction): void {
                $query->orderBy('transaction_date', $direction)->orderBy('id', $direction);
            })
            ->paginate(15)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'accounts' => $user->accounts()->orderBy('name')->get(['id', 'name']),
            'categories' => $user->categories()->orderBy('name')->get(['id', 'name', 'type']),
            'filters' => [
                'q' => $filters['q'] ?? '',
                'account_id' => (string) ($filters['account_id'] ?? ''),
                'category_id' => (string) ($filters['category_id'] ?? ''),
                'type' => $filters['type'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
                'sort' => $sort,
                'direction' => $direction,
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
