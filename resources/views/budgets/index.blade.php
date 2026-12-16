<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">{{ __('budgets.title') }}</h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ $periodLabel }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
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
                <x-button :href="route('budgets.create', ['year' => $year, 'month' => $month])">{{ __('budgets.add') }}</x-button>
            </div>
        </div>
    </x-slot>

    <div
        class="flex flex-col gap-6"
        x-data="{ hidden: false }"
        x-init="hidden = window.localStorage.getItem('fintrack-balances-hidden') === '1'"
        x-on:fintrack-balances.window="hidden = $event.detail"
    >
        @if ($errors->any())
            <x-error-state>{{ $errors->first() }}</x-error-state>
        @endif

        <form method="GET" action="{{ route('budgets.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5" x-data="{ submitting: false }" x-on:submit="submitting = true">
            <div class="flex flex-col gap-1">
                <x-input-label for="month" :value="__('budgets.month')" />
                <x-select id="month" name="month">
                    @foreach ($monthOptions as $option)
                        <option value="{{ $option['value'] }}" @selected($month === $option['value'])>{{ $option['label'] }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex flex-col gap-1">
                <x-input-label for="year" :value="__('budgets.year')" />
                <x-select id="year" name="year">
                    @foreach ($yearOptions as $option)
                        <option value="{{ $option }}" @selected($year === $option)>{{ $option }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex flex-col gap-1">
                <x-input-label for="category_id" :value="__('budgets.category')" />
                <x-select id="category_id" name="category_id">
                    <option value="">{{ __('budgets.all_categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex flex-col gap-1">
                <x-input-label for="q" :value="__('budgets.search')" />
                <x-text-input id="q" name="q" type="search" :value="$filters['q']" :placeholder="__('budgets.search_placeholder')" />
            </div>
            <div class="flex items-end">
                <x-primary-button x-bind:disabled="submitting">
                    <span x-show="!submitting">{{ __('budgets.apply') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('budgets.applying') }}</span>
                </x-primary-button>
            </div>
        </form>

        <article class="grid grid-cols-1 gap-4 rounded-lg border border-line bg-ink p-5 text-white dark:rounded-none dark:border-x-0 dark:border-t-0 dark:border-b dark:border-line-dark dark:bg-transparent dark:px-0 dark:pb-6 dark:pt-1 dark:text-mist sm:grid-cols-3">
            <div>
                <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('budgets.total_amount') }}</p>
                <p class="mt-1 text-xl font-semibold tabular-nums dark:text-2xl">
                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($totals['amount']) }}</span>
                    <span x-show="hidden" x-cloak>••••</span>
                </p>
            </div>
            <div>
                <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('budgets.total_spent') }}</p>
                <p class="mt-1 text-xl font-semibold tabular-nums text-expense-bright dark:text-2xl dark:text-[#E85D5D]">
                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($totals['spent']) }}</span>
                    <span x-show="hidden" x-cloak>••••</span>
                </p>
            </div>
            <div>
                <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('budgets.total_remaining') }}</p>
                <p @class([
                    'mt-1 text-xl font-semibold tabular-nums dark:text-2xl',
                    'text-income-bright dark:text-[#2ECC85]' => \App\Support\Rupiah::toCents($totals['remaining']) > 0,
                    'text-expense-bright dark:text-[#E85D5D]' => \App\Support\Rupiah::toCents($totals['remaining']) < 0,
                ])>
                    <span x-show="!hidden">{{ \App\Support\Rupiah::format($totals['remaining']) }}</span>
                    <span x-show="hidden" x-cloak>••••</span>
                </p>
            </div>
        </article>

        <x-card>
            @if (count($rows) === 0)
                <x-empty-state :title="__('budgets.empty')" :href="route('budgets.create', ['year' => $year, 'month' => $month])" :action="__('budgets.empty_action')" />
            @else
                <div class="flex flex-col gap-5 px-5 py-5 lg:hidden">
                    @foreach ($rows as $row)
                        @include('budgets.partials.card', ['row' => $row])
                    @endforeach
                </div>
                <div class="hidden lg:block">
                    <table class="min-w-full text-sm">
                        <thead class="border-b border-line text-left text-xs font-medium text-muted dark:border-line-dark dark:text-haze">
                            <tr>
                                <th class="px-5 py-3">{{ __('budgets.category') }}</th>
                                <th class="px-5 py-3">{{ __('budgets.amount') }}</th>
                                <th class="px-5 py-3">{{ __('budgets.spent') }}</th>
                                <th class="px-5 py-3">{{ __('budgets.remaining') }}</th>
                                <th class="px-5 py-3">{{ __('budgets.progress') }}</th>
                                <th class="px-5 py-3"><span class="sr-only">{{ __('budgets.edit') }}</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line dark:divide-line-dark">
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="px-5 py-4 font-medium text-ink dark:text-mist">
                                        <a href="{{ route('budgets.show', $row['budget']) }}" class="hover:text-accent-text dark:hover:text-white">{{ $row['budget']->category->name }}</a>
                                    </td>
                                    <td class="px-5 py-4 tabular-nums text-ink dark:text-mist">
                                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['budget']->amount) }}</span>
                                        <span x-show="hidden" x-cloak>••••</span>
                                    </td>
                                    <td class="px-5 py-4 tabular-nums text-expense-text dark:text-expense-bright">
                                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['usage']['spent']) }}</span>
                                        <span x-show="hidden" x-cloak>••••</span>
                                    </td>
                                    <td @class([
                                        'px-5 py-4 tabular-nums font-medium',
                                        'text-income-text dark:text-income-bright' => \App\Support\Rupiah::toCents($row['usage']['remaining']) > 0,
                                        'text-expense-text dark:text-expense-bright' => \App\Support\Rupiah::toCents($row['usage']['remaining']) < 0,
                                        'text-ink dark:text-mist' => \App\Support\Rupiah::toCents($row['usage']['remaining']) === 0,
                                    ])>
                                        <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['usage']['remaining']) }}</span>
                                        <span x-show="hidden" x-cloak>••••</span>
                                    </td>
                                    <td class="min-w-56 px-5 py-4">
                                        @include('budgets.partials.usage', ['budget' => $row['budget'], 'usage' => $row['usage']])
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <x-button variant="ghost" :href="route('budgets.edit', $row['budget'])">{{ __('budgets.edit') }}</x-button>
                                            <form method="POST" action="{{ route('budgets.destroy', $row['budget']) }}" onsubmit="return confirm(@js(__('budgets.confirm_delete')));">
                                                @csrf
                                                @method('DELETE')
                                                <x-danger-button>{{ __('budgets.delete') }}</x-danger-button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card>
            <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('budgets.history') }}</h3>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('budgets.history_hint') }}</p>
            </div>
            @if (count($historyRows) === 0)
                <x-empty-state :title="__('budgets.no_history')" />
            @else
                <div class="flex flex-col divide-y divide-line dark:divide-line-dark">
                    @foreach ($historyRows as $row)
                        <a href="{{ route('budgets.show', $row['budget']) }}" class="flex min-h-11 flex-wrap items-center justify-between gap-3 px-5 py-4">
                            <span>
                                <span class="block font-medium text-ink dark:text-mist">{{ $row['budget']->category->name }}</span>
                                <span class="mt-1 block text-xs text-muted dark:text-haze">{{ $row['budget']->periodStart()->translatedFormat('F Y') }}</span>
                            </span>
                            <span class="text-sm tabular-nums text-ink dark:text-mist">
                                <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['usage']['spent']) }} / {{ \App\Support\Rupiah::format($row['budget']->amount) }}</span>
                                <span x-show="hidden" x-cloak>••••</span>
                            </span>
                            <x-badge :tone="$row['usage']['status'] === 'over' ? 'expense' : ($row['usage']['status'] === 'near' ? 'warning' : 'income')">
                                {{ __('budgets.statuses.'.$row['usage']['status']) }}
                            </x-badge>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>
