<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferRequest;
use App\Models\Account;
use App\Models\Transfer;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Transfer::class);

        $user = $this->currentUser($request);

        $rules = [
            'q' => ['nullable', 'string', 'max:100'],
            'account_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date', 'after_or_equal:2000-01-01'],
            'to' => ['nullable', 'date', 'after_or_equal:2000-01-01'],
        ];

        if ($request->filled('from') && $request->filled('to')) {
            $rules['to'][] = 'after_or_equal:from';
        }

        $filters = $request->validate($rules, [
            'from.after_or_equal' => __('transfers.validation.date_min'),
            'to.after_or_equal' => __('transfers.validation.date_min'),
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $like = $search === '' ? null : '%'.addcslashes($search, '%_\\').'%';

        $transfers = $user->transfers()
            ->with(['fromAccount', 'toAccount'])
            ->when($filters['account_id'] ?? null, function ($query, $accountId): void {
                $query->where(function ($query) use ($accountId): void {
                    $query->where('from_account_id', $accountId)
                        ->orWhere('to_account_id', $accountId);
                });
            })
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('transfer_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('transfer_date', '<=', $to))
            ->when($like, function ($query) use ($like, $user): void {
                $query->where(function ($query) use ($like, $user): void {
                    $query->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('fromAccount', fn ($account) => $account->where('user_id', $user->id)->where('name', 'like', $like))
                        ->orWhereHas('toAccount', fn ($account) => $account->where('user_id', $user->id)->where('name', 'like', $like));
                });
            })
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('transfers.index', [
            'transfers' => $transfers,
            'accounts' => $user->accounts()->orderBy('name')->get(['id', 'name']),
            'hasActiveFilters' => $search !== '' || ! empty($filters['account_id'] ?? null) || ! empty($filters['from'] ?? null) || ! empty($filters['to'] ?? null),
            'filters' => [
                'q' => $filters['q'] ?? '',
                'account_id' => (string) ($filters['account_id'] ?? ''),
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Transfer::class);

        $accounts = $this->availableAccounts($this->currentUser($request));

        return view('transfers.create', [
            'accounts' => $accounts,
            'transfer' => new Transfer([
                'transfer_date' => now('Asia/Jakarta')->toDateString(),
                'from_account_id' => $accounts->first()?->id,
            ]),
        ]);
    }

    public function store(TransferRequest $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $source = $this->ownedAccount($user, (int) $request->validated('from_account_id'));

        if ($response = $this->negativeConfirmation($request, $source)) {
            return $response;
        }

        $user->transfers()->create($this->transferAttributes($request));

        return redirect()
            ->route('transfers.index')
            ->with('success', __('transfers.created'));
    }

    public function show(Transfer $transfer): View
    {
        Gate::authorize('view', $transfer);

        $transfer->load(['fromAccount', 'toAccount']);

        return view('transfers.show', [
            'transfer' => $transfer,
        ]);
    }

    public function edit(Request $request, Transfer $transfer): View
    {
        Gate::authorize('update', $transfer);

        return view('transfers.edit', [
            'accounts' => $this->availableAccounts($this->currentUser($request), $transfer),
            'transfer' => $transfer,
        ]);
    }

    public function update(TransferRequest $request, Transfer $transfer): RedirectResponse
    {
        $source = $this->ownedAccount($this->currentUser($request), (int) $request->validated('from_account_id'));

        if ($response = $this->negativeConfirmation($request, $source, $transfer)) {
            return $response;
        }

        $transfer->update($this->transferAttributes($request));

        return redirect()
            ->route('transfers.index')
            ->with('success', __('transfers.updated'));
    }

    public function destroy(Transfer $transfer): RedirectResponse
    {
        Gate::authorize('delete', $transfer);

        $transfer->delete();

        return redirect()
            ->route('transfers.index')
            ->with('success', __('transfers.deleted'));
    }

    /**
     * @return array{from_account_id: mixed, to_account_id: mixed, amount: mixed, title: mixed, description: mixed, transfer_date: mixed}
     */
    private function transferAttributes(TransferRequest $request): array
    {
        return $request->safe()->only([
            'from_account_id',
            'to_account_id',
            'amount',
            'title',
            'description',
            'transfer_date',
        ]);
    }

    private function negativeConfirmation(TransferRequest $request, Account $source, ?Transfer $transfer = null): ?RedirectResponse
    {
        if ($request->boolean('confirm_negative') || ! $this->sourceWouldBeNegative($source, (string) $request->validated('amount'), (string) $request->validated('transfer_date'), $transfer)) {
            return null;
        }

        $projected = $this->projectedSourceBalance($source, (string) $request->validated('amount'), (string) $request->validated('transfer_date'), $transfer);

        return back()
            ->withInput()
            ->with('transfer_warning', __('transfers.negative_warning', [
                'balance' => Rupiah::format($projected),
            ]));
    }

    private function sourceWouldBeNegative(Account $source, string $amount, string $date, ?Transfer $transfer): bool
    {
        return Rupiah::toCents($this->projectedSourceBalance($source, $amount, $date, $transfer)) < 0;
    }

    private function projectedSourceBalance(Account $source, string $amount, string $date, ?Transfer $transfer): string
    {
        $cents = Rupiah::toCents($source->runningBalance());
        $opening = $source->opening_balance_date->toDateString();

        if ($transfer instanceof Transfer
            && $transfer->from_account_id === $source->id
            && $transfer->transfer_date->toDateString() >= $opening) {
            $cents += Rupiah::toCents($transfer->amount);
        }

        if ($date >= $opening) {
            $cents -= Rupiah::toCents($amount);
        }

        return Rupiah::fromCents($cents);
    }

    private function ownedAccount(User $user, int $accountId): Account
    {
        $account = $user->accounts()->whereKey($accountId)->first();

        if (! $account instanceof Account) {
            abort(403);
        }

        return $account;
    }

    /**
     * @return Collection<int, Account>
     */
    private function availableAccounts(User $user, ?Transfer $transfer = null): Collection
    {
        return $user->accounts()
            ->where(function ($query) use ($transfer): void {
                $query->whereNull('archived_at');

                if ($transfer instanceof Transfer) {
                    $query->orWhereIn('id', [$transfer->from_account_id, $transfer->to_account_id]);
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
