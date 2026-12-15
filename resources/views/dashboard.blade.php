<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ __('dashboard.title') }}
                </h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">
                    {{ __('dashboard.subtitle') }} ({{ $currentPeriodLabel }})
                </p>
            </div>
            <button
                type="button"
                class="inline-flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-medium text-accent-text hover:bg-accent-muted dark:text-accent-soft dark:hover:bg-elevated"
                x-data="{ hidden: false }"
                x-init="hidden = window.localStorage.getItem('fintrack-balances-hidden') === '1'"
                x-on:click="hidden = !hidden; window.localStorage.setItem('fintrack-balances-hidden', hidden ? '1' : '0'); $dispatch('fintrack-balances', hidden)"
                x-bind:aria-pressed="hidden"
                x-bind:aria-label="hidden ? '{{ __('dashboard.show_balances') }}' : '{{ __('dashboard.hide_balances') }}'"
            >
                <x-icon name="eye" class="h-4 w-4" x-show="hidden" x-cloak />
                <x-icon name="eye-off" class="h-4 w-4" x-show="!hidden" />
                <span x-text="hidden ? '{{ __('dashboard.show_balances') }}' : '{{ __('dashboard.hide_balances') }}'"></span>
            </button>
        </div>
    </x-slot>

    <div
        class="flex flex-col gap-6"
        x-data="{ hidden: false }"
        x-init="hidden = window.localStorage.getItem('fintrack-balances-hidden') === '1'"
        x-on:fintrack-balances.window="hidden = $event.detail"
    >
        @if ($periodError)
            <x-error-state>{{ $periodError }}</x-error-state>
        @endif
        @if ($errors->any())
            <x-error-state>{{ $errors->first() }}</x-error-state>
        @endif

        <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" x-data="{ period: @js($period), submitting: false }" x-on:submit="submitting = true">
            <div class="flex flex-col gap-1">
                <x-input-label for="period" :value="__('dashboard.period')" />
                <x-select id="period" name="period" x-model="period">
                    <option value="week">{{ __('dashboard.week') }}</option>
                    <option value="month">{{ __('dashboard.month') }}</option>
                    <option value="last_month">{{ __('dashboard.last_month') }}</option>
                    <option value="year">{{ __('dashboard.year') }}</option>
                    <option value="custom">{{ __('dashboard.custom') }}</option>
                </x-select>
            </div>
            <div class="flex flex-col gap-1" x-show="period === 'custom'" x-cloak>
                <x-input-label for="from" :value="__('dashboard.from')" />
                <x-text-input id="from" name="from" type="date" :value="$from" />
            </div>
            <div class="flex flex-col gap-1" x-show="period === 'custom'" x-cloak>
                <x-input-label for="to" :value="__('dashboard.to')" />
                <x-text-input id="to" name="to" type="date" :value="$to" />
            </div>
            <div class="flex items-end">
                <x-primary-button x-bind:disabled="submitting">
                    <span x-show="!submitting">{{ __('dashboard.apply') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('dashboard.applying') }}</span>
                </x-primary-button>
            </div>
        </form>

        <article class="flex flex-col gap-4 rounded-lg border border-line bg-ink p-5 text-white dark:border-line-dark dark:bg-panel dark:text-mist">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-silver">{{ __('dashboard.total_balance') }}</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight tabular-nums">
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($totalBalance) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-xs font-medium text-silver">{{ __('dashboard.net') }}</p>
                    <p @class([
                        'mt-2 text-xl font-semibold tabular-nums',
                        'text-income-bright' => \App\Support\Rupiah::toCents($balance) > 0,
                        'text-expense-bright' => \App\Support\Rupiah::toCents($balance) < 0,
                    ])>
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($balance) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 border-t border-white/15 pt-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-medium text-silver">{{ __('dashboard.income') }}</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-income-bright">
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($income) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium text-silver">{{ __('dashboard.expense') }}</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-expense-bright">
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($expense) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
            </div>
        </article>

        <x-card>
            <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('dashboard.accounts') }}</h3>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('dashboard.accounts_hint') }}</p>
            </div>
            <div class="flex flex-col divide-y divide-line dark:divide-line-dark">
                @forelse ($accountOverview as $item)
                    @php $cents = \App\Support\Rupiah::toCents($item['balance']); @endphp
                    <a href="{{ route('accounts.show', $item['account']) }}" class="flex min-h-11 items-center justify-between gap-3 px-5 py-4">
                        <span>
                            <span class="block font-medium text-ink dark:text-mist">{{ $item['account']->name }}</span>
                            <span class="mt-1 block text-xs text-muted dark:text-haze">{{ __('accounts.types.'.$item['account']->type) }}</span>
                        </span>
                        <span @class([
                            'font-semibold tabular-nums',
                            'text-income-text dark:text-income-bright' => $cents > 0,
                            'text-expense-text dark:text-expense-bright' => $cents < 0,
                            'text-ink dark:text-mist' => $cents === 0,
                        ])>
                            <span x-show="!hidden">{{ \App\Support\Rupiah::format($item['balance']) }}</span>
                            <span x-show="hidden" x-cloak>••••</span>
                        </span>
                    </a>
                @empty
                    <x-empty-state :title="__('dashboard.no_accounts')" :href="route('accounts.create')" :action="__('accounts.add')" />
                @endforelse
            </div>
        </x-card>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-card>
                <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                    <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('dashboard.chart') }}</h3>
                    <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('dashboard.chart_hint') }}</p>
                </div>
                @if ($hasFlow)
                    <div class="flex h-48 items-end gap-6 px-5 py-6" role="img" aria-label="{{ __('dashboard.income') }} {{ \App\Support\Rupiah::format($income) }}, {{ __('dashboard.expense') }} {{ \App\Support\Rupiah::format($expense) }}">
                        <div class="flex h-full flex-1 flex-col justify-end gap-2">
                            <div class="rounded-t-md bg-income" style="height: {{ max($incomePercent, 4) }}%"></div>
                            <p class="text-xs font-medium text-income-text dark:text-income-bright">{{ __('dashboard.income') }}</p>
                            <p class="text-sm font-semibold tabular-nums text-ink dark:text-mist">
                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($income) }}</span>
                                <span x-show="hidden" x-cloak>••••</span>
                            </p>
                        </div>
                        <div class="flex h-full flex-1 flex-col justify-end gap-2">
                            <div class="rounded-t-md bg-expense" style="height: {{ max($expensePercent, 4) }}%"></div>
                            <p class="text-xs font-medium text-expense-text dark:text-expense-bright">{{ __('dashboard.expense') }}</p>
                            <p class="text-sm font-semibold tabular-nums text-ink dark:text-mist">
                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($expense) }}</span>
                                <span x-show="hidden" x-cloak>••••</span>
                            </p>
                        </div>
                    </div>
                @else
                    <x-empty-state :title="__('dashboard.no_chart')" />
                @endif
            </x-card>

            <x-card>
                <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                    <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('dashboard.spending') }}</h3>
                </div>
                <div class="flex flex-col gap-4 px-5 py-5">
                    @forelse ($spending as $row)
                        <div>
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="font-medium text-ink dark:text-mist">{{ $row->name }}</span>
                                <span class="tabular-nums text-expense-text dark:text-expense-bright">
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($row->total) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-canvas dark:bg-elevated" role="img" aria-label="{{ $row->name }} {{ \App\Support\Rupiah::format($row->total) }}">
                                <div class="h-full rounded-full bg-expense" style="width: {{ max($row->percent, 4) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <x-empty-state :title="__('dashboard.no_spending')" />
                    @endforelse
                </div>
            </x-card>
        </div>

        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 dark:border-line-dark">
                <div>
                    <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('dashboard.recent_transactions') }}</h3>
                    <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('dashboard.recent_transactions_hint') }}</p>
                </div>
                <x-text-link :href="route('transactions.index')">{{ __('dashboard.manage_transactions') }}</x-text-link>
            </div>
            <div class="flex flex-col divide-y divide-line lg:hidden dark:divide-line-dark">
                @forelse ($latestTransactions as $transaction)
                    <a href="{{ route('transactions.show', $transaction) }}" class="flex items-start justify-between gap-4 px-5 py-4">
                        <span class="min-w-0">
                            <span class="block font-medium text-ink dark:text-mist">{{ $transaction->title ?: ($transaction->category->name ?? __('transactions.no_category')) }}</span>
                            <span class="mt-1 block text-sm text-muted dark:text-haze">{{ $transaction->transaction_date->format('d/m/Y') }} · {{ $transaction->description ?: '-' }}</span>
                        </span>
                        <span class="shrink-0 text-sm font-semibold tabular-nums">
                            @if ($transaction->category && $transaction->category->type === 'income')
                                <span class="text-income-text dark:text-income-bright" x-show="!hidden">+ {{ \App\Support\Rupiah::format($transaction->amount) }}</span>
                            @else
                                <span class="text-expense-text dark:text-expense-bright" x-show="!hidden">- {{ \App\Support\Rupiah::format($transaction->amount) }}</span>
                            @endif
                            <span x-show="hidden" x-cloak>••••</span>
                        </span>
                    </a>
                @empty
                    <x-empty-state :title="__('dashboard.no_transactions')" :href="route('transactions.create')" :action="__('dashboard.add_transaction')" />
                @endforelse
            </div>
            <div class="hidden lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs font-medium uppercase tracking-wide text-muted dark:text-haze">
                        <tr>
                            <th class="px-5 py-3 font-medium">{{ __('dashboard.date') }}</th>
                            <th class="px-5 py-3 font-medium">{{ __('dashboard.category') }}</th>
                            <th class="px-5 py-3 font-medium">{{ __('dashboard.description') }}</th>
                            <th class="px-5 py-3 text-right font-medium">{{ __('dashboard.amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line dark:divide-line-dark">
                        @forelse ($latestTransactions as $transaction)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 text-slateblue dark:text-haze">{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-ink dark:text-mist">
                                    <a href="{{ route('transactions.show', $transaction) }}">{{ $transaction->title ?: ($transaction->category->name ?? __('transactions.no_category')) }}</a>
                                </td>
                                <td class="px-5 py-4 text-slateblue dark:text-haze">{{ $transaction->description ?: '-' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-semibold tabular-nums">
                                    @if ($transaction->category && $transaction->category->type === 'income')
                                        <span class="text-income-text dark:text-income-bright" x-show="!hidden">+ {{ \App\Support\Rupiah::format($transaction->amount) }}</span>
                                    @else
                                        <span class="text-expense-text dark:text-expense-bright" x-show="!hidden">- {{ \App\Support\Rupiah::format($transaction->amount) }}</span>
                                    @endif
                                    <span x-show="hidden" x-cloak>••••</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <x-empty-state :title="__('dashboard.no_transactions')" :href="route('transactions.create')" :action="__('dashboard.add_transaction')" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 dark:border-line-dark">
                <div>
                    <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('dashboard.recent_transfers') }}</h3>
                    <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('dashboard.recent_transfers_hint') }}</p>
                </div>
                <x-text-link :href="route('transfers.index')">{{ __('dashboard.manage_transfers') }}</x-text-link>
            </div>
            <div class="flex flex-col divide-y divide-line dark:divide-line-dark">
                @forelse ($latestTransfers as $transfer)
                    <a href="{{ route('transfers.show', $transfer) }}" class="flex min-h-11 items-center justify-between gap-3 px-5 py-4">
                        <span>
                            <span class="block font-medium text-ink dark:text-mist">{{ $transfer->title }}</span>
                            <span class="mt-1 block text-sm text-muted dark:text-haze">{{ $transfer->transfer_date->format('d/m/Y') }} · {{ $transfer->fromAccount->name ?? '-' }} → {{ $transfer->toAccount->name ?? '-' }}</span>
                        </span>
                        <span class="font-semibold tabular-nums text-ink dark:text-mist">
                            <span x-show="!hidden">{{ \App\Support\Rupiah::format($transfer->amount) }}</span>
                            <span x-show="hidden" x-cloak>••••</span>
                        </span>
                    </a>
                @empty
                    <x-empty-state :title="__('dashboard.no_transfers')" :href="route('transfers.create')" :action="__('dashboard.add_transfer')" />
                @endforelse
            </div>
        </x-card>
    </div>
</x-app-layout>
