<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ __('analytics.title') }}
                </h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">
                    {{ __('analytics.subtitle') }} ({{ $currentPeriodLabel }})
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

        <form method="GET" action="{{ route('analytics.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" x-data="{ period: @js($period), submitting: false }" x-on:submit="submitting = true">
            <div class="flex flex-col gap-1">
                <x-input-label for="period" :value="__('analytics.period')" />
                <x-select id="period" name="period" x-model="period">
                    <option value="week">{{ __('analytics.week') }}</option>
                    <option value="month">{{ __('analytics.month') }}</option>
                    <option value="last_month">{{ __('analytics.last_month') }}</option>
                    <option value="year">{{ __('analytics.year') }}</option>
                    <option value="custom">{{ __('analytics.custom') }}</option>
                </x-select>
            </div>
            <div class="flex flex-col gap-1" x-show="period === 'custom'" x-cloak>
                <x-input-label for="from" :value="__('analytics.from')" />
                <x-text-input id="from" name="from" type="date" :value="$from" />
            </div>
            <div class="flex flex-col gap-1" x-show="period === 'custom'" x-cloak>
                <x-input-label for="to" :value="__('analytics.to')" />
                <x-text-input id="to" name="to" type="date" :value="$to" />
            </div>
            <div class="flex flex-col gap-1">
                <x-input-label for="account_id" :value="__('analytics.account')" />
                <x-select id="account_id" name="account_id">
                    <option value="">{{ __('analytics.all_accounts') }}</option>
                    @foreach ($filterAccounts as $account)
                        <option value="{{ $account->id }}" @selected($accountId === (string) $account->id)>
                            {{ $account->name }}@if ($account->archived_at) ({{ __('analytics.archived') }}) @endif
                        </option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex flex-col gap-1">
                <x-input-label for="category_id" :value="__('analytics.category')" />
                <x-select id="category_id" name="category_id">
                    <option value="">{{ __('analytics.all_categories') }}</option>
                    @foreach ($filterCategories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId === (string) $category->id)>
                            {{ $category->name }} · {{ __('analytics.types.'.$category->type) }}
                        </option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex items-end">
                <x-primary-button x-bind:disabled="submitting">
                    <span x-show="!submitting">{{ __('analytics.apply') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('analytics.applying') }}</span>
                </x-primary-button>
            </div>
        </form>

        <article class="flex flex-col gap-4 rounded-lg border border-line bg-ink p-5 text-white dark:border-line-dark dark:bg-panel dark:text-mist">
            <div>
                <h3 class="text-base font-semibold">{{ __('analytics.overview') }}</h3>
                <p class="mt-1 text-sm text-silver">{{ __('analytics.overview_hint') }}</p>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-silver">{{ __('analytics.income') }}</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums text-income-bright">
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($income) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium text-silver">{{ __('analytics.expense') }}</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums text-expense-bright">
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($expense) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium text-silver">{{ __('analytics.net') }}</p>
                    <p @class([
                        'mt-1 text-xl font-semibold tabular-nums',
                        'text-income-bright' => \App\Support\Rupiah::toCents($net) > 0,
                        'text-expense-bright' => \App\Support\Rupiah::toCents($net) < 0,
                    ])>
                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($net) }}</span>
                        <span x-show="hidden" x-cloak>••••</span>
                    </p>
                </div>
            </div>
        </article>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-card>
                <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                    <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('analytics.income_analysis') }}</h3>
                </div>
                <div class="flex flex-col gap-4 px-5 py-5">
                    @forelse ($incomeRows as $row)
                        <div>
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="font-medium text-ink dark:text-mist">{{ $row->name }}</span>
                                <span class="tabular-nums text-income-text dark:text-income-bright">
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($row->total) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-canvas dark:bg-elevated" role="img" title="{{ $row->name }} {{ \App\Support\Rupiah::format($row->total) }}" aria-label="{{ $row->name }} {{ \App\Support\Rupiah::format($row->total) }}">
                                <div class="h-full rounded-full bg-income" style="width: {{ $row->percent }}%"></div>
                            </div>
                        </div>
                    @empty
                        <x-empty-state :title="__('analytics.no_income')" />
                    @endforelse
                </div>
            </x-card>

            <x-card>
                <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                    <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('analytics.expense_analysis') }}</h3>
                </div>
                <div class="flex flex-col gap-4 px-5 py-5">
                    @forelse ($expenseRows as $row)
                        <div>
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="font-medium text-ink dark:text-mist">{{ $row->name }}</span>
                                <span class="tabular-nums text-expense-text dark:text-expense-bright">
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($row->total) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-canvas dark:bg-elevated" role="img" title="{{ $row->name }} {{ \App\Support\Rupiah::format($row->total) }}" aria-label="{{ $row->name }} {{ \App\Support\Rupiah::format($row->total) }}">
                                <div class="h-full rounded-full bg-expense" style="width: {{ $row->percent }}%"></div>
                            </div>
                        </div>
                    @empty
                        <x-empty-state :title="__('analytics.no_expense')" />
                    @endforelse
                </div>
            </x-card>
        </div>

        <x-card>
            <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('analytics.trends') }}</h3>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ $trendGranularity === 'month' ? __('analytics.trends_month') : __('analytics.trends_day') }}</p>
            </div>
            @if ($hasFlow)
                <div class="overflow-x-auto px-5 py-5">
                    <div class="flex min-w-max items-end gap-2" role="img" aria-label="{{ __('analytics.trends') }}">
                        @foreach ($trend as $point)
                            <div class="flex w-12 flex-col items-center gap-2" title="{{ $point['tooltip'] }}">
                                <div class="flex h-32 items-end gap-1">
                                    <div class="w-2 rounded-t-sm bg-income" style="height: {{ $point['incomePercent'] }}%" title="{{ $point['tooltip'] }}"></div>
                                    <div class="w-2 rounded-t-sm bg-expense" style="height: {{ $point['expensePercent'] }}%" title="{{ $point['tooltip'] }}"></div>
                                </div>
                                <span class="text-center text-[10px] font-medium leading-tight text-muted dark:text-haze">{{ $point['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4 flex flex-wrap gap-4 text-xs font-medium">
                        <span class="inline-flex items-center gap-2 text-income-text dark:text-income-bright"><span class="h-2 w-2 rounded-full bg-income"></span>{{ __('analytics.income') }}</span>
                        <span class="inline-flex items-center gap-2 text-expense-text dark:text-expense-bright"><span class="h-2 w-2 rounded-full bg-expense"></span>{{ __('analytics.expense') }}</span>
                    </div>
                </div>
            @else
                <x-empty-state :title="__('analytics.no_trend')" />
            @endif
        </x-card>

        <x-card>
            <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('analytics.accounts') }}</h3>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('analytics.accounts_hint') }}</p>
            </div>
            @if (count($accountRows) === 0)
                <x-empty-state :title="__('analytics.no_accounts')" />
            @else
                <div class="flex flex-col gap-5 px-5 py-5">
                    @foreach ($accountRows as $row)
                        <div>
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <span>
                                    <span class="block font-medium text-ink dark:text-mist">{{ $row['name'] }}</span>
                                    <span class="mt-1 block text-xs text-muted dark:text-haze">{{ __('accounts.types.'.$row['type']) }}</span>
                                </span>
                                <span @class([
                                    'text-sm font-semibold tabular-nums',
                                    'text-income-text dark:text-income-bright' => \App\Support\Rupiah::toCents($row['net']) > 0,
                                    'text-expense-text dark:text-expense-bright' => \App\Support\Rupiah::toCents($row['net']) < 0,
                                    'text-ink dark:text-mist' => \App\Support\Rupiah::toCents($row['net']) === 0,
                                ])>
                                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['net']) }}</span>
                                    <span x-show="hidden" x-cloak>••••</span>
                                </span>
                            </div>
                            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div role="img" title="{{ $row['name'] }} {{ __('analytics.income') }} {{ \App\Support\Rupiah::format($row['income']) }}" aria-label="{{ $row['name'] }} {{ __('analytics.income') }} {{ \App\Support\Rupiah::format($row['income']) }}">
                                    <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                                        <span class="font-medium text-income-text dark:text-income-bright">{{ __('analytics.income') }}</span>
                                        <span class="tabular-nums text-ink dark:text-mist">
                                            <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['income']) }}</span>
                                            <span x-show="hidden" x-cloak>••••</span>
                                        </span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-canvas dark:bg-elevated">
                                        <div class="h-full rounded-full bg-income" style="width: {{ $row['incomePercent'] }}%"></div>
                                    </div>
                                </div>
                                <div role="img" title="{{ $row['name'] }} {{ __('analytics.expense') }} {{ \App\Support\Rupiah::format($row['expense']) }}" aria-label="{{ $row['name'] }} {{ __('analytics.expense') }} {{ \App\Support\Rupiah::format($row['expense']) }}">
                                    <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                                        <span class="font-medium text-expense-text dark:text-expense-bright">{{ __('analytics.expense') }}</span>
                                        <span class="tabular-nums text-ink dark:text-mist">
                                            <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['expense']) }}</span>
                                            <span x-show="hidden" x-cloak>••••</span>
                                        </span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-canvas dark:bg-elevated">
                                        <div class="h-full rounded-full bg-expense" style="width: {{ $row['expensePercent'] }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card>
            <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('analytics.comparison') }}</h3>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('analytics.comparison_hint') }} {{ $currentPeriodLabel }} / {{ $previousPeriodLabel }}</p>
            </div>
            @if ($hasComparison)
                <div class="grid grid-cols-1 gap-6 px-5 py-5 sm:grid-cols-2">
                    @foreach ([
                        ['key' => 'income', 'current' => $income, 'previous' => $previousIncome, 'bar' => 'bg-income', 'text' => 'text-income-text dark:text-income-bright'],
                        ['key' => 'expense', 'current' => $expense, 'previous' => $previousExpense, 'bar' => 'bg-expense', 'text' => 'text-expense-text dark:text-expense-bright'],
                    ] as $column)
                        @php
                            $currentCents = \App\Support\Rupiah::toCents($column['current']);
                            $previousCents = \App\Support\Rupiah::toCents($column['previous']);
                            $currentPercent = $currentCents === 0 ? 0 : max(4, (int) round(($currentCents / $comparisonMax) * 100));
                            $previousPercent = $previousCents === 0 ? 0 : max(4, (int) round(($previousCents / $comparisonMax) * 100));
                            $currentTooltip = __('analytics.current_period').' '.$currentPeriodLabel.' '.__('analytics.'.$column['key']).' '.\App\Support\Rupiah::format($column['current']);
                            $previousTooltip = __('analytics.previous_period').' '.$previousPeriodLabel.' '.__('analytics.'.$column['key']).' '.\App\Support\Rupiah::format($column['previous']);
                        @endphp
                        <div>
                            <p class="text-sm font-medium {{ $column['text'] }}">{{ __('analytics.'.$column['key']) }}</p>
                            <div class="mt-3 flex h-36 items-end gap-4" role="img" aria-label="{{ $currentTooltip }}. {{ $previousTooltip }}">
                                <div class="flex h-full flex-1 flex-col justify-end gap-2" title="{{ $currentTooltip }}">
                                    <div class="rounded-t-md {{ $column['bar'] }}" style="height: {{ $currentPercent }}%"></div>
                                    <p class="text-xs font-medium text-ink dark:text-mist">{{ __('analytics.current_period') }}</p>
                                    <p class="text-sm font-semibold tabular-nums text-ink dark:text-mist">
                                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($column['current']) }}</span>
                                        <span x-show="hidden" x-cloak>••••</span>
                                    </p>
                                </div>
                                <div class="flex h-full flex-1 flex-col justify-end gap-2" title="{{ $previousTooltip }}">
                                    <div class="rounded-t-md {{ $column['bar'] }} opacity-60" style="height: {{ $previousPercent }}%"></div>
                                    <p class="text-xs font-medium text-muted dark:text-haze">{{ __('analytics.previous_period') }}</p>
                                    <p class="text-sm font-semibold tabular-nums text-ink dark:text-mist">
                                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($column['previous']) }}</span>
                                        <span x-show="hidden" x-cloak>••••</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="border-t border-line px-5 py-4 text-sm text-muted dark:border-line-dark dark:text-haze">
                    {{ __('analytics.net') }}:
                    <span class="font-semibold tabular-nums text-ink dark:text-mist" x-show="!hidden">{{ \App\Support\Rupiah::format($net) }}</span>
                    <span x-show="hidden" x-cloak>••••</span>
                    <span class="text-muted dark:text-haze"> / </span>
                    <span class="font-semibold tabular-nums text-ink dark:text-mist" x-show="!hidden">{{ \App\Support\Rupiah::format($previousNet) }}</span>
                    <span x-show="hidden" x-cloak>••••</span>
                </p>
            @else
                <x-empty-state :title="__('analytics.no_comparison')" />
            @endif
        </x-card>

        <x-card>
            <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('analytics.insights_title') }}</h3>
            </div>
            @if (count($insights) === 0)
                <x-empty-state :title="__('analytics.no_insights')" />
            @else
                <ul class="flex flex-col gap-3 px-5 py-5">
                    @foreach ($insights as $insight)
                        <li class="text-sm leading-6 text-ink dark:text-mist">{{ $insight }}</li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
</x-app-layout>
