<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ __('dashboard.title') }}
                </h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">
                    {{ $currentPeriodLabel }}
                </p>
            </div>
            <button
                type="button"
                class="inline-flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-medium text-accent-text hover:bg-accent-muted dark:rounded-[6px] dark:text-haze dark:hover:bg-elevated dark:hover:text-mist"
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
                <x-text-input id="from" name="from" type="date" min="2000-01-01" :value="$from" />
            </div>
            <div class="flex flex-col gap-1" x-show="period === 'custom'" x-cloak>
                <x-input-label for="to" :value="__('dashboard.to')" />
                <x-text-input id="to" name="to" type="date" min="2000-01-01" :value="$to" />
            </div>
            <div class="flex items-end">
                <x-primary-button x-bind:disabled="submitting">
                    <span x-show="!submitting">{{ __('dashboard.apply') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('dashboard.applying') }}</span>
                </x-primary-button>
            </div>
        </form>

        <article class="flex flex-col gap-4 rounded-lg border border-line bg-ink p-5 text-white dark:rounded-none dark:border-x-0 dark:border-t-0 dark:border-b dark:border-line-dark dark:bg-transparent dark:px-0 dark:pb-6 dark:pt-1 dark:text-mist">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('dashboard.total_balance') }}</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight tabular-nums dark:text-[2rem] dark:leading-tight">
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($totalBalance) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('dashboard.net') }}</p>
                    <p @class([
                        'mt-2 text-xl font-semibold tabular-nums',
                        'text-income-bright dark:text-[#2ECC85]' => \App\Support\Rupiah::toCents($balance) > 0,
                        'text-expense-bright dark:text-[#E85D5D]' => \App\Support\Rupiah::toCents($balance) < 0,
                    ])>
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($balance) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 border-t border-white/15 pt-4 sm:grid-cols-2 dark:border-line-dark">
                <div>
                    <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('dashboard.income') }}</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-income-bright dark:text-lg dark:text-[#2ECC85]">
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($income) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('dashboard.expense') }}</p>
                    <p class="mt-1 text-base font-semibold tabular-nums text-expense-bright dark:text-lg dark:text-[#E85D5D]">
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($expense) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
            </div>
        </article>

        <x-card>
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line px-5 py-4 dark:border-line-dark">
                <div>
                    <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('dashboard.budget_overview') }}</h3>
                    <p class="mt-1 text-sm text-muted dark:text-haze">{{ $budgetSummary['monthLabel'] }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button variant="ghost" :href="route('budgets.index', ['year' => $budgetSummary['year'], 'month' => $budgetSummary['month']])">
                        <x-icon name="budget" class="h-4 w-4" />
                        {{ __('budgets.title') }}
                    </x-button>
                    @if ($budgetSummary['hasBudgets'])
                        <x-button variant="secondary" :href="route('budgets.create', ['year' => $budgetSummary['year'], 'month' => $budgetSummary['month']])">
                            {{ __('budgets.add') }}
                        </x-button>
                    @endif
                </div>
            </div>

            @if (! $budgetSummary['hasBudgets'])
                <x-empty-state
                    :title="__('dashboard.budget_empty')"
                    :href="route('budgets.create', ['year' => $budgetSummary['year'], 'month' => $budgetSummary['month']])"
                    :action="__('dashboard.budget_empty_action')"
                />
            @else
                @php
                    $budgetStatusTone = match ($budgetSummary['status']) {
                        'over' => 'expense',
                        'near' => 'warning',
                        default => 'income',
                    };
                @endphp

                <div class="flex flex-col gap-5 px-5 py-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <p class="text-xs font-medium text-muted dark:text-haze">{{ __('budgets.total_amount') }}</p>
                            <p class="mt-1 text-lg font-semibold tabular-nums text-ink dark:text-mist">
                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($budgetSummary['total']) }}</span>
                                <span x-show="hidden" x-cloak>••••</span>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-muted dark:text-haze">{{ __('budgets.total_spent') }}</p>
                            <p class="mt-1 text-lg font-semibold tabular-nums text-ink dark:text-mist">
                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($budgetSummary['spent']) }}</span>
                                <span x-show="hidden" x-cloak>••••</span>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-muted dark:text-haze">{{ __('budgets.total_remaining') }}</p>
                            <p class="mt-1 text-lg font-semibold tabular-nums text-ink dark:text-mist">
                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($budgetSummary['remaining']) }}</span>
                                <span x-show="hidden" x-cloak>••••</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 border-t border-line pt-4 dark:border-line-dark">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="font-medium text-ink dark:text-mist">{{ __('budgets.progress') }}</span>
                            <span class="flex items-center gap-2">
                                <span class="font-semibold tabular-nums text-ink dark:text-mist">{{ $budgetSummary['percent'] }}%</span>
                                <x-badge :tone="$budgetStatusTone">{{ __('budgets.statuses.'.$budgetSummary['status']) }}</x-badge>
                            </span>
                        </div>
                        <div
                            class="h-2 overflow-hidden rounded-full bg-canvas dark:rounded-[2px] dark:bg-elevated"
                            role="img"
                            aria-label="{{ __('budgets.progress') }} {{ $budgetSummary['percent'] }}%"
                        >
                            <div class="h-full rounded-full bg-ink transition-[width] duration-300 dark:rounded-[2px] dark:bg-mist" style="width: {{ $budgetSummary['bar'] }}%"></div>
                        </div>
                        <div class="flex flex-wrap justify-between gap-2 text-xs text-muted dark:text-haze">
                            @if ($budgetSummary['topCategory'])
                                <span>
                                    {{ __('dashboard.budget_top_category') }}:
                                    <strong class="font-medium text-ink dark:text-mist">{{ $budgetSummary['topCategory']['budget']->category->name }}</strong>
                                    ({{ $budgetSummary['topCategory']['usage']['percent'] }}%)
                                </span>
                            @endif
                            <span>{{ __('dashboard.budget_over_limit_count', ['count' => $budgetSummary['overBudgetCount']]) }}</span>
                        </div>
                        @if ($budgetSummary['warning'])
                            <p class="text-xs font-medium text-muted dark:text-haze">{{ __('budgets.warnings.'.$budgetSummary['warning']) }}</p>
                        @endif
                    </div>

                    <div class="flex flex-col divide-y divide-line dark:divide-line-dark">
                        @foreach ($budgetSummary['rows'] as $row)
                            @php
                                $rowStatusTone = match ($row['usage']['status']) {
                                    'over' => 'expense',
                                    'near' => 'warning',
                                    default => 'income',
                                };
                            @endphp
                            <div class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-medium text-ink dark:text-mist">{{ $row['budget']->category->name }}</span>
                                        <x-badge :tone="$rowStatusTone">{{ __('budgets.statuses.'.$row['usage']['status']) }}</x-badge>
                                    </div>
                                    <div class="mt-2 grid grid-cols-3 gap-3 text-xs text-muted dark:text-haze">
                                        <div>
                                            <span class="block">{{ __('budgets.amount') }}</span>
                                            <span class="font-medium tabular-nums text-ink dark:text-mist">
                                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['budget']->amount) }}</span>
                                                <span x-show="hidden" x-cloak>••••</span>
                                            </span>
                                        </div>
                                        <div>
                                            <span class="block">{{ __('budgets.spent') }}</span>
                                            <span class="font-medium tabular-nums text-ink dark:text-mist">
                                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['usage']['spent']) }}</span>
                                                <span x-show="hidden" x-cloak>••••</span>
                                            </span>
                                        </div>
                                        <div>
                                            <span class="block">{{ __('budgets.remaining') }}</span>
                                            <span class="font-medium tabular-nums text-ink dark:text-mist">
                                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['usage']['remaining']) }}</span>
                                                <span x-show="hidden" x-cloak>••••</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 sm:w-44">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-canvas dark:rounded-[2px] dark:bg-elevated" role="img" aria-label="{{ $row['budget']->category->name }} {{ $row['usage']['percent'] }}%">
                                        <div class="h-full rounded-full bg-ink dark:rounded-[2px] dark:bg-mist" style="width: {{ $row['usage']['bar'] }}%"></div>
                                    </div>
                                    <span class="w-12 text-right text-xs font-medium tabular-nums text-ink dark:text-mist">{{ $row['usage']['percent'] }}%</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </x-card>

        <x-card>
            <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('dashboard.accounts') }}</h3>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('dashboard.accounts_hint') }}</p>
            </div>
            <div class="flex flex-col divide-y divide-line dark:divide-line-dark">
                @forelse ($accountOverview as $item)
                    @php $cents = \App\Support\Rupiah::toCents($item['balance']); @endphp
                    <a href="{{ route('accounts.show', $item['account']) }}" class="flex min-h-11 items-center justify-between gap-3 px-5 py-4 dark:hover:bg-[#171A1F] dark:transition-colors">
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
                    <div class="flex h-48 items-end gap-6 px-5 py-6 dark:hidden" role="group" aria-label="{{ __('dashboard.chart') }}">
                        <div class="flex h-full flex-1 flex-col justify-end gap-2">
                            <button type="button" class="group relative block w-full rounded-t-md focus:outline-none focus:ring-2 focus:ring-accent" style="height: {{ max($incomePercent, 4) }}%" aria-label="{{ __('dashboard.income') }}">
                                <span class="block h-full rounded-t-md bg-income"></span>
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-0 z-20 mb-2 w-max max-w-[12rem] whitespace-normal rounded-md bg-ink px-3 py-2 text-center text-xs font-medium leading-snug text-white opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                                    {{ __('dashboard.income') }}:
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($income) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </span>
                            </button>
                            <p class="text-xs font-medium text-income-text dark:text-income-bright">{{ __('dashboard.income') }}</p>
                            <p class="text-sm font-semibold tabular-nums text-ink dark:text-mist">
                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($income) }}</span>
                                <span x-show="hidden" x-cloak>••••</span>
                            </p>
                        </div>
                        <div class="flex h-full flex-1 flex-col justify-end gap-2">
                            <button type="button" class="group relative block w-full rounded-t-md focus:outline-none focus:ring-2 focus:ring-accent" style="height: {{ max($expensePercent, 4) }}%" aria-label="{{ __('dashboard.expense') }}">
                                <span class="block h-full rounded-t-md bg-expense"></span>
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full right-0 z-20 mb-2 w-max max-w-[12rem] whitespace-normal rounded-md bg-ink px-3 py-2 text-center text-xs font-medium leading-snug text-white opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                                    {{ __('dashboard.expense') }}:
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($expense) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </span>
                            </button>
                            <p class="text-xs font-medium text-expense-text dark:text-expense-bright">{{ __('dashboard.expense') }}</p>
                            <p class="text-sm font-semibold tabular-nums text-ink dark:text-mist">
                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($expense) }}</span>
                                <span x-show="hidden" x-cloak>••••</span>
                            </p>
                        </div>
                    </div>

                    <div class="hidden px-5 py-5 dark:block" role="group" aria-label="{{ __('dashboard.chart') }}">
                        @php
                            $incomeY = 82 - (max($incomePercent, 4) * 0.68);
                            $expenseY = 82 - (max($expensePercent, 4) * 0.68);
                        @endphp
                        <div class="relative">
                            <svg viewBox="0 0 320 96" class="w-full overflow-visible" aria-hidden="true">
                                <line x1="0" y1="14" x2="320" y2="14" stroke="#23272F" stroke-width="1" />
                                <line x1="0" y1="48" x2="320" y2="48" stroke="#23272F" stroke-width="1" />
                                <line x1="0" y1="82" x2="320" y2="82" stroke="#2F343E" stroke-width="1" />
                                <polyline fill="none" stroke="#2ECC85" stroke-width="2" stroke-linejoin="miter" points="16,82 160,{{ $incomeY }} 304,{{ $incomeY }}" />
                                <circle cx="16" cy="82" r="2.5" fill="#2ECC85" />
                                <circle cx="160" cy="{{ $incomeY }}" r="3" fill="#2ECC85" />
                                <circle cx="304" cy="{{ $incomeY }}" r="3" fill="#2ECC85" />
                                <polyline fill="none" stroke="#E85D5D" stroke-width="2" stroke-linejoin="miter" points="16,82 160,{{ $expenseY }} 304,{{ $expenseY }}" />
                                <circle cx="16" cy="82" r="2.5" fill="#E85D5D" />
                                <circle cx="160" cy="{{ $expenseY }}" r="3" fill="#E85D5D" />
                                <circle cx="304" cy="{{ $expenseY }}" r="3" fill="#E85D5D" />
                            </svg>
                            <button type="button" class="group absolute h-6 w-6 -translate-x-1/2 -translate-y-1/2 rounded-full focus:outline-none focus:ring-2 focus:ring-mist" style="left: 50%; top: {{ ($incomeY / 96) * 100 }}%" aria-label="{{ __('dashboard.income') }}">
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-1 w-max max-w-[12rem] -translate-x-1/2 whitespace-normal rounded-md bg-mist px-3 py-2 text-center text-xs font-medium leading-snug text-night opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                                    {{ __('dashboard.income') }}:
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($income) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </span>
                            </button>
                            <button type="button" class="group absolute h-6 w-6 -translate-x-1/2 -translate-y-1/2 rounded-full focus:outline-none focus:ring-2 focus:ring-mist" style="left: 95%; top: {{ ($incomeY / 96) * 100 }}%" aria-label="{{ __('dashboard.income') }}">
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full right-0 z-20 mb-1 w-max max-w-[12rem] whitespace-normal rounded-md bg-mist px-3 py-2 text-center text-xs font-medium leading-snug text-night opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                                    {{ __('dashboard.income') }}:
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($income) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </span>
                            </button>
                            <button type="button" class="group absolute h-6 w-6 -translate-x-1/2 -translate-y-1/2 rounded-full focus:outline-none focus:ring-2 focus:ring-mist" style="left: 50%; top: {{ ($expenseY / 96) * 100 }}%" aria-label="{{ __('dashboard.expense') }}">
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-1 w-max max-w-[12rem] -translate-x-1/2 whitespace-normal rounded-md bg-mist px-3 py-2 text-center text-xs font-medium leading-snug text-night opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                                    {{ __('dashboard.expense') }}:
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($expense) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </span>
                            </button>
                            <button type="button" class="group absolute h-6 w-6 -translate-x-1/2 -translate-y-1/2 rounded-full focus:outline-none focus:ring-2 focus:ring-mist" style="left: 95%; top: {{ ($expenseY / 96) * 100 }}%" aria-label="{{ __('dashboard.expense') }}">
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full right-0 z-20 mb-1 w-max max-w-[12rem] whitespace-normal rounded-md bg-mist px-3 py-2 text-center text-xs font-medium leading-snug text-night opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                                    {{ __('dashboard.expense') }}:
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($expense) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </span>
                            </button>
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-4 border-t border-line-dark pt-4">
                            <div>
                                <p class="flex items-center gap-2 text-[11px] font-medium uppercase tracking-[0.08em] text-haze">
                                    <span class="inline-block h-2 w-2 rounded-[1px] bg-[#2ECC85]"></span>
                                    {{ __('dashboard.income') }}
                                </p>
                                <p class="mt-1 text-base font-semibold tabular-nums text-[#2ECC85]">
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($income) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </p>
                            </div>
                            <div>
                                <p class="flex items-center gap-2 text-[11px] font-medium uppercase tracking-[0.08em] text-haze">
                                    <span class="inline-block h-2 w-2 rounded-[1px] bg-[#E85D5D]"></span>
                                    {{ __('dashboard.expense') }}
                                </p>
                                <p class="mt-1 text-base font-semibold tabular-nums text-[#E85D5D]">
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($expense) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </p>
                            </div>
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
                <div class="flex flex-col gap-4 px-5 py-5 dark:hidden">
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

                <div class="hidden px-5 py-5 dark:block">
                    @if (count($spending) === 0)
                        <x-empty-state :title="__('dashboard.no_spending')" />
                    @else
                        @php
                            $donutPalette = ['#E85D5D', '#F4F5F7', '#A1A7B3', '#646B78', '#424854', '#2C313A'];
                            $spendingSum = collect($spending)->sum(fn ($r) => max((float) $r->percent, 0.1));
                            $radius = 46;
                            $circumference = 2 * pi() * $radius;
                            $offset = 0;
                        @endphp
                        <div class="flex flex-col items-center gap-6 sm:flex-row sm:items-center">
                            <div class="relative h-32 w-32 shrink-0">
                                <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90" role="img" aria-label="{{ __('dashboard.spending') }}">
                                    <circle cx="60" cy="60" r="{{ $radius }}" fill="none" stroke="#1A1D22" stroke-width="7" />
                                    @foreach ($spending as $index => $row)
                                        @php
                                            $share = $spendingSum > 0 ? (max((float) $row->percent, 0.1) / $spendingSum) : 0;
                                            $dash = $share * $circumference;
                                            $color = $donutPalette[$index % count($donutPalette)];
                                        @endphp
                                        <circle
                                            cx="60"
                                            cy="60"
                                            r="{{ $radius }}"
                                            fill="none"
                                            stroke="{{ $color }}"
                                            stroke-width="7"
                                            stroke-dasharray="{{ number_format($dash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                            stroke-dashoffset="{{ number_format(-$offset, 2, '.', '') }}"
                                            stroke-linecap="butt"
                                        />
                                        @php $offset += $dash; @endphp
                                    @endforeach
                                </svg>
                                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                                    <span class="text-lg font-semibold tabular-nums text-mist">{{ count($spending) }}</span>
                                    <span class="text-xs uppercase tracking-[0.08em] text-haze">{{ __('dashboard.categories_label') }}</span>
                                </div>
                            </div>

                            <div class="flex w-full min-w-0 flex-1 flex-col gap-2.5">
                                @foreach ($spending as $index => $row)
                                    @php
                                        $color = $donutPalette[$index % count($donutPalette)];
                                        $pct = $spendingSum > 0 ? round((max((float) $row->percent, 0) / $spendingSum) * 100) : 0;
                                    @endphp
                                    <div class="group relative flex items-center justify-between gap-3 text-sm" tabindex="0" aria-label="{{ $row->name }} {{ $pct }}%">
                                        <span aria-hidden="true" class="pointer-events-none absolute bottom-full right-0 z-20 mb-2 w-max max-w-[12rem] whitespace-normal rounded-md bg-mist px-3 py-2 text-xs font-medium leading-snug text-night opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                                            {{ $row->name }} · {{ $pct }}% ·
                                            <span x-show="!hidden">{{ \App\Support\Rupiah::format($row->total) }}</span>
                                            <span x-show="hidden" x-cloak>••••</span>
                                        </span>
                                        <div class="flex min-w-0 items-center gap-2.5">
                                            <span class="h-2.5 w-2.5 shrink-0 rounded-[2px]" style="background-color: {{ $color }}"></span>
                                            <span class="truncate font-medium text-mist">{{ $row->name }}</span>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-3 tabular-nums">
                                            <span class="text-xs text-haze">{{ $pct }}%</span>
                                            <span class="font-medium text-[#E85D5D]">
                                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($row->total) }}</span>
                                                <span x-show="hidden" x-cloak>••••</span>
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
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
                    <thead class="text-xs font-medium uppercase tracking-wide text-muted dark:border-b dark:border-line-dark dark:bg-[#0E1013] dark:text-[11px] dark:tracking-[0.08em] dark:text-haze">
                        <tr>
                            <th class="px-5 py-3 font-medium">{{ __('dashboard.date') }}</th>
                            <th class="px-5 py-3 font-medium">{{ __('dashboard.category') }}</th>
                            <th class="px-5 py-3 font-medium">{{ __('dashboard.description') }}</th>
                            <th class="px-5 py-3 text-right font-medium">{{ __('dashboard.amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line dark:divide-line-dark">
                        @forelse ($latestTransactions as $transaction)
                            <tr class="dark:hover:bg-[#171A1F] dark:transition-colors">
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
