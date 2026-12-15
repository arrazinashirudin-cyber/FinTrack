<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Transaction::class);

        $transactions = $this->currentUser($request)
            ->transactions()
            ->with('category')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15);

        return view('transactions.index', [
            'transactions' => $transactions,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Transaction::class);

        return view('transactions.create', [
            'categories' => $this->availableCategories($this->currentUser($request)),
            'transaction' => new Transaction([
                'transaction_date' => now('Asia/Jakarta')->toDateString(),
            ]),
            'selectedType' => old('type', 'expense'),
        ]);
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $this->currentUser($request)->transactions()->create($this->transactionAttributes($request));

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil ditambahkan.');
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        Gate::authorize('update', $transaction);

        $transaction->load('category');

        return view('transactions.edit', [
            'categories' => $this->availableCategories($this->currentUser($request), $transaction),
            'transaction' => $transaction,
            'selectedType' => old('type', $transaction->category?->type ?? 'expense'),
        ]);
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $transaction->update($this->transactionAttributes($request));

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $transaction->delete();

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaksi berhasil dihapus.');
    }

    /**
     * @return array{category_id: mixed, amount: mixed, description: mixed, transaction_date: mixed}
     */
    private function transactionAttributes(TransactionRequest $request): array
    {
        return $request->safe()->only([
            'category_id',
            'amount',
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

    private function currentUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
