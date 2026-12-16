<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">{{ $budget->category->name }}</h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('budgets.show_title') }} · {{ $periodLabel }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button variant="secondary" :href="route('budgets.edit', $budget)">{{ __('budgets.edit') }}</x-button>
                <x-button variant="ghost" :href="route('budgets.index', ['year' => $budget->year, 'month' => $budget->month])">{{ __('budgets.back') }}</x-button>
            </div>
        </div>
    </x-slot>

    <div
        class="flex flex-col gap-6"
        x-data="{ hidden: false }"
        x-init="hidden = window.localStorage.getItem('fintrack-balances-hidden') === '1'"
        x-on:fintrack-balances.window="hidden = $event.detail"
    >
        <article class="flex flex-col gap-4 rounded-lg border border-line bg-ink p-5 text-white dark:rounded-none dark:border-x-0 dark:border-t-0 dark:border-b dark:border-line-dark dark:bg-transparent dark:px-0 dark:pb-6 dark:pt-1 dark:text-mist">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('budgets.amount') }}</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums dark:text-2xl">
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($budget->amount) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('budgets.spent') }}</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums text-expense-bright dark:text-2xl dark:text-[#E85D5D]">
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($usage['spent']) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('budgets.remaining') }}</p>
                    <p @class([
                        'mt-1 text-xl font-semibold tabular-nums dark:text-2xl',
                        'text-income-bright dark:text-[#2ECC85]' => \App\Support\Rupiah::toCents($usage['remaining']) > 0,
                        'text-expense-bright dark:text-[#E85D5D]' => \App\Support\Rupiah::toCents($usage['remaining']) < 0,
                    ])>
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($usage['remaining']) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
            </div>
        </article>

        <x-card class="p-5">
            @include('budgets.partials.usage', ['budget' => $budget, 'usage' => $usage])
        </x-card>

        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 dark:border-line-dark">
                <div>
                    <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('budgets.transactions') }}</h3>
                    <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('budgets.transactions_hint') }}</p>
                </div>
                <x-button variant="ghost" :href="route('transactions.create')">{{ __('budgets.add_transaction') }}</x-button>
            </div>
            @if ($transactions->isEmpty())
                <x-empty-state :title="__('budgets.no_transactions')" :href="route('transactions.create')" :action="__('budgets.add_transaction')" />
            @else
                <div class="flex flex-col divide-y divide-line dark:divide-line-dark">
                    @foreach ($transactions as $transaction)
                        <a href="{{ route('transactions.show', $transaction) }}" class="flex min-h-11 items-start justify-between gap-4 px-5 py-4">
                            <span class="min-w-0">
                                <span class="block font-medium text-ink dark:text-mist">{{ $transaction->title ?: $budget->category->name }}</span>
                                <span class="mt-1 block text-sm text-muted dark:text-haze">
                                    {{ $transaction->transaction_date->format('d/m/Y') }}
                                    · {{ $transaction->account->name ?? '-' }}
                                </span>
                            </span>
                            <span class="shrink-0 text-sm font-semibold tabular-nums text-expense-text dark:text-expense-bright">
                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($transaction->amount) }}</span>
                                <span x-show="hidden" x-cloak>••••</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>

        <form method="POST" action="{{ route('budgets.destroy', $budget) }}" onsubmit="return confirm(@js(__('budgets.confirm_delete')));">
            @csrf
            @method('DELETE')
            <x-danger-button>{{ __('budgets.delete') }}</x-danger-button>
        </form>
    </div>
</x-app-layout>
