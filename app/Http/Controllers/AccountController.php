<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Account::class);

        $accounts = $this->currentUser($request)
            ->accounts()
            ->orderByRaw('case when archived_at is null then 0 else 1 end')
            ->orderBy('name')
            ->get();

        $balances = [];
        $activeCents = 0;

        foreach ($accounts as $account) {
            $balance = $account->runningBalance();
            $balances[$account->id] = $balance;

            if ($account->archived_at === null) {
                $activeCents += Rupiah::toCents($balance);
            }
        }

        return view('accounts.index', [
            'accounts' => $accounts,
            'balances' => $balances,
            'activeTotal' => Rupiah::fromCents($activeCents),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Account::class);

        return view('accounts.create', [
            'account' => new Account([
                'type' => 'cash',
                'opening_balance' => '0.00',
                'opening_balance_date' => now('Asia/Jakarta')->toDateString(),
            ]),
        ]);
    }

    public function store(AccountRequest $request): RedirectResponse
    {
        $account = $this->currentUser($request)->accounts()->create($request->safe()->only([
            'name',
            'type',
            'opening_balance',
            'opening_balance_date',
        ]));

        return redirect()
            ->route('accounts.show', $account)
            ->with('success', __('accounts.created'));
    }

    public function show(Request $request, Account $account): View
    {
        Gate::authorize('view', $account);

        $filters = $request->validate([
            'from' => ['nullable', 'date', 'after_or_equal:2000-01-01'],
            'to' => ['nullable', 'date', 'after_or_equal:2000-01-01'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'from.after_or_equal' => __('accounts.validation.date_min'),
            'to.after_or_equal' => __('accounts.validation.date_min'),
        ]);

        return view('accounts.show', [
            'account' => $account,
            'balance' => $account->runningBalance(),
            'entries' => $this->activity(
                $account,
                isset($filters['from']) ? (string) $filters['from'] : null,
                isset($filters['to']) ? (string) $filters['to'] : null,
                trim((string) ($filters['q'] ?? '')),
            ),
            'filters' => [
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
                'q' => $filters['q'] ?? '',
            ],
            'hasHistory' => $account->transactions()->exists()
                || $account->incomingTransfers()->exists()
                || $account->outgoingTransfers()->exists(),
        ]);
    }

    public function edit(Account $account): View
    {
        Gate::authorize('update', $account);

        return view('accounts.edit', [
            'account' => $account,
        ]);
    }

    public function update(AccountRequest $request, Account $account): RedirectResponse
    {
        $account->update($request->safe()->only([
            'name',
            'type',
            'opening_balance',
            'opening_balance_date',
        ]));

        return redirect()
            ->route('accounts.show', $account)
            ->with('success', __('accounts.updated'));
    }

    public function archive(Account $account): RedirectResponse
    {
        Gate::authorize('update', $account);

        $activeCount = Account::query()
            ->whereBelongsTo($account->user)
            ->whereNull('archived_at')
            ->count();

        if ($account->archived_at === null && $activeCount <= 1) {
            return redirect()
                ->route('accounts.index')
                ->with('error', __('accounts.last_active'));
        }

        $account->update([
            'archived_at' => now(),
        ]);

        return redirect()
            ->route('accounts.index')
            ->with('success', __('accounts.archived_success'));
    }

    public function restore(Account $account): RedirectResponse
    {
        Gate::authorize('update', $account);

        $account->update([
            'archived_at' => null,
        ]);

        return redirect()
            ->route('accounts.index')
            ->with('success', __('accounts.restored'));
    }

    /**
     * @return Collection<int, array{id: int, date: string, kind: string, label: string, note: ?string, amount: string, direction: string, counts: bool}>
     */
    private function activity(Account $account, ?string $from, ?string $to, string $search): Collection
    {
        $like = $search === '' ? null : '%'.addcslashes($search, '%_\\').'%';
        $openingDate = $account->opening_balance_date->toDateString();

        $transactions = $account->transactions()
            ->with('category')
            ->when($from, fn ($query) => $query->whereDate('transaction_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('transaction_date', '<=', $to))
            ->when($like, function ($query) use ($like): void {
                $query->where(function ($query) use ($like): void {
                    $query->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('amount', 'like', $like);
                });
            })
            ->get()
            ->map(function (Transaction $transaction) use ($openingDate): array {
                $kind = $transaction->category?->type === 'income' ? 'income' : 'expense';
                $date = $transaction->transaction_date->toDateString();

                return [
                    'id' => $transaction->id,
                    'date' => $date,
                    'kind' => $kind,
                    'label' => $transaction->title ?: ($transaction->category?->name ?? ''),
                    'note' => $transaction->description,
                    'amount' => (string) $transaction->amount,
                    'direction' => $kind === 'income' ? 'in' : 'out',
                    'counts' => $date >= $openingDate,
                ];
            });

        $transfers = $account->incomingTransfers()
            ->when($from, fn ($query) => $query->whereDate('transfer_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('transfer_date', '<=', $to))
            ->when($like, function ($query) use ($like): void {
                $query->where(function ($query) use ($like): void {
                    $query->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('amount', 'like', $like);
                });
            })
            ->get()
            ->map(fn (Transfer $transfer): array => $this->transferEntry($transfer, 'transfer_in', 'in', $openingDate))
            ->concat(
                $account->outgoingTransfers()
                    ->when($from, fn ($query) => $query->whereDate('transfer_date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('transfer_date', '<=', $to))
                    ->when($like, function ($query) use ($like): void {
                        $query->where(function ($query) use ($like): void {
                            $query->where('title', 'like', $like)
                                ->orWhere('description', 'like', $like)
                                ->orWhere('amount', 'like', $like);
                        });
                    })
                    ->get()
                    ->map(fn (Transfer $transfer): array => $this->transferEntry($transfer, 'transfer_out', 'out', $openingDate))
            );

        return $transactions
            ->concat($transfers)
            ->sortByDesc(fn (array $entry): string => $entry['date'].sprintf('%010d', $entry['id']))
            ->values();
    }

    /**
     * @return array{id: int, date: string, kind: string, label: string, note: ?string, amount: string, direction: string, counts: bool}
     */
    private function transferEntry(Transfer $transfer, string $kind, string $direction, string $openingDate): array
    {
        $date = $transfer->transfer_date->toDateString();

        return [
            'id' => $transfer->id,
            'date' => $date,
            'kind' => $kind,
            'label' => $transfer->title,
            'note' => $transfer->description,
            'amount' => (string) $transfer->amount,
            'direction' => $direction,
            'counts' => $date >= $openingDate,
        ];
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
