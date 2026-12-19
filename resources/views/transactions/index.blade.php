<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                {{ __('transactions.index_title') }}
            </h2>

            <x-button :href="route('transactions.create')">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('transactions.add') }}
            </x-button>
            <x-button :href="route('transactions.import.form')">
                <x-icon name="upload" class="h-4 w-4" />
                {{ __('transactions.import_csv') }}
            </x-button>
        </div>
    </x-slot>

    <x-card>
        <form method="GET" action="{{ route('transactions.index') }}" class="border-b border-line px-4 py-4 dark:border-line-dark" x-data="{ open: false, period: @js($filters['period']) }">
            <div class="flex flex-col gap-3">
                <div class="flex flex-col gap-1">
                    <x-input-label for="q" :value="__('transactions.search')" />
                    <x-text-input id="q" name="q" type="search" maxlength="100" :value="$filters['q']" :placeholder="__('transactions.search_placeholder')" />
                    @if ($filters['q'] !== '')
                        <p>
                            <a href="{{ route('transactions.index', collect(request()->query())->except(['q', 'page'])->all()) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist">{{ __('transactions.clear_search') }}</a>
                        </p>
                    @endif
                </div>

                <div>
                    <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-md border border-line bg-surface px-4 text-sm font-medium text-ink dark:border-line-dark dark:bg-elevated dark:text-mist md:hidden" @click="open = !open" x-bind:aria-expanded="open" aria-controls="transaction-filters">
                        {{ __('transactions.filters') }}
                        @if ($activeFilterCount > 0)
                            <x-badge tone="neutral">{{ __('transactions.active_filters', ['count' => $activeFilterCount]) }}</x-badge>
                        @endif
                    </button>
                </div>
            </div>

            <div id="transaction-filters" :class="open ? 'grid' : 'hidden md:grid'" class="mt-4 grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="flex flex-col gap-1">
                    <x-input-label for="period" :value="__('transactions.period')" />
                    <x-select id="period" name="period" x-model="period">
                        <option value="all" @selected($filters['period'] === 'all')>{{ __('transactions.periods.all') }}</option>
                        <option value="today" @selected($filters['period'] === 'today')>{{ __('transactions.periods.today') }}</option>
                        <option value="week" @selected($filters['period'] === 'week')>{{ __('transactions.periods.week') }}</option>
                        <option value="month" @selected($filters['period'] === 'month')>{{ __('transactions.periods.month') }}</option>
                        <option value="last_month" @selected($filters['period'] === 'last_month')>{{ __('transactions.periods.last_month') }}</option>
                        <option value="year" @selected($filters['period'] === 'year')>{{ __('transactions.periods.year') }}</option>
                        <option value="custom" @selected($filters['period'] === 'custom')>{{ __('transactions.periods.custom') }}</option>
                    </x-select>
                </div>
                <div class="flex flex-col gap-1" x-show="period === 'custom'" x-cloak>
                    <x-input-label for="from" :value="__('transactions.from')" />
                    <x-text-input id="from" name="from" type="date" min="2000-01-01" :value="$filters['from']" x-bind:disabled="period !== 'custom'" />
                </div>
                <div class="flex flex-col gap-1" x-show="period === 'custom'" x-cloak>
                    <x-input-label for="to" :value="__('transactions.to')" />
                    <x-text-input id="to" name="to" type="date" min="2000-01-01" :value="$filters['to']" x-bind:disabled="period !== 'custom'" />
                </div>
                <div class="flex flex-col gap-1">
                    <x-input-label for="filter_type" :value="__('transactions.type')" />
                    <x-select id="filter_type" name="type">
                        <option value="">{{ __('transactions.all_types') }}</option>
                        <option value="income" @selected($filters['type'] === 'income')>{{ __('transactions.income') }}</option>
                        <option value="expense" @selected($filters['type'] === 'expense')>{{ __('transactions.expense') }}</option>
                    </x-select>
                </div>
                <div class="flex flex-col gap-1">
                    <x-input-label for="filter_account" :value="__('transactions.account')" />
                    <x-select id="filter_account" name="account_id">
                        <option value="">{{ __('transactions.all_accounts') }}</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected($filters['account_id'] === (string) $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div class="flex flex-col gap-1">
                    <x-input-label for="filter_category" :value="__('transactions.category')" />
                    <x-select id="filter_category" name="category_id">
                        <option value="">{{ __('transactions.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div class="flex flex-col gap-1">
                    <x-input-label for="amount_min" :value="__('transactions.amount_min')" />
                    <x-text-input id="amount_min" name="amount_min" type="number" step="0.01" min="0" inputmode="decimal" :value="$filters['amount_min']" />
                </div>
                <div class="flex flex-col gap-1">
                    <x-input-label for="amount_max" :value="__('transactions.amount_max')" />
                    <x-text-input id="amount_max" name="amount_max" type="number" step="0.01" min="0" inputmode="decimal" :value="$filters['amount_max']" />
                    <p class="text-xs text-muted dark:text-haze">{{ __('transactions.amount_exact_hint') }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <x-input-label for="sort_filter" :value="__('transactions.sort')" />
                    <x-select id="sort_filter" name="sort">
                        <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('transactions.sort_options.newest') }}</option>
                        <option value="oldest" @selected($filters['sort'] === 'oldest')>{{ __('transactions.sort_options.oldest') }}</option>
                        <option value="highest" @selected($filters['sort'] === 'highest')>{{ __('transactions.sort_options.highest') }}</option>
                        <option value="lowest" @selected($filters['sort'] === 'lowest')>{{ __('transactions.sort_options.lowest') }}</option>
                    </x-select>
                </div>
                <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-4">
                    <x-primary-button>{{ __('transactions.filter') }}</x-primary-button>
                    <x-button variant="secondary" :href="route('transactions.index')">{{ __('transactions.reset') }}</x-button>
                </div>
            </div>
            @if ($errors->any())
                <div class="mt-4">
                    <x-error-state>{{ $errors->first() }}</x-error-state>
                </div>
            @endif
        </form>

        <p class="border-b border-line px-4 py-3 text-sm text-muted dark:border-line-dark dark:text-haze">
            {{ __('transactions.results_count', ['count' => $transactions->total()]) }}
            @if ($activeFilterCount > 0)
                · {{ __('transactions.active_filters', ['count' => $activeFilterCount]) }}
            @endif
        </p>

        <div class="flex flex-col divide-y divide-line lg:hidden dark:divide-line-dark">
            @forelse ($transactions as $transaction)
                <article class="flex flex-col gap-3 px-4 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('transactions.show', $transaction) }}" class="font-medium text-ink dark:text-mist">
                                {{ $transaction->title ?: ($transaction->category->name ?? __('transactions.no_category')) }}
                            </a>
                            <p class="mt-1 text-sm text-muted dark:text-haze">
                                {{ $transaction->transaction_date->format('d/m/Y') }}
                                · {{ $transaction->account->name ?? '-' }}
                            </p>
                            <p class="mt-1 text-sm text-slateblue dark:text-haze">
                                {{ $transaction->description ?: '-' }}
                            </p>
                        </div>
                        <p class="shrink-0 text-sm font-semibold tabular-nums">
                            @if ($transaction->category && $transaction->category->type === 'income')
                                <span class="text-income-text dark:text-income-bright">+ {{ \App\Support\Rupiah::format($transaction->amount) }}</span>
                            @else
                                <span class="text-expense-text dark:text-expense-bright">- {{ \App\Support\Rupiah::format($transaction->amount) }}</span>
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-4">
                        <a href="{{ route('transactions.show', $transaction) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('transactions.view') }}</a>
                        <a href="{{ route('transactions.edit', $transaction) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('transactions.edit') }}</a>
                        <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm(@js(__('transactions.confirm_delete')));">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-expense-text dark:text-[#E85D5D]">{{ __('transactions.delete') }}</button>
                        </form>
                    </div>
                </article>
            @empty
                @if ($activeFilterCount > 0)
                    <x-empty-state :title="__('transactions.empty_filtered')" :href="route('transactions.index')" :action="__('transactions.reset')" />
                @else
                    <x-empty-state :title="__('transactions.empty')" :href="route('transactions.create')" :action="__('transactions.empty_action')" />
                @endif
            @endforelse
        </div>

        <div class="hidden lg:block">
            <table class="w-full text-left text-sm">
                <thead class="text-xs font-medium uppercase tracking-wide text-muted dark:border-b dark:border-line-dark dark:bg-[#0E1013] dark:text-[11px] dark:tracking-[0.08em] dark:text-haze">
                    <tr>
                        <th class="px-5 py-3 font-medium">{{ __('transactions.sort_date') }}</th>
                        <th class="px-5 py-3 font-medium">{{ __('transactions.category') }}</th>
                        <th class="px-5 py-3 font-medium">{{ __('transactions.account') }}</th>
                        <th class="px-5 py-3 font-medium">{{ __('transactions.description') }}</th>
                        <th class="px-5 py-3 text-right font-medium">{{ __('transactions.amount') }}</th>
                        <th class="px-5 py-3 text-right font-medium">{{ __('transactions.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line dark:divide-line-dark">
                    @forelse ($transactions as $transaction)
                        <tr class="dark:hover:bg-[#171A1F] dark:transition-colors">
                            <td class="whitespace-nowrap px-5 py-4 text-slateblue dark:text-haze">
                                {{ $transaction->transaction_date->format('d/m/Y') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 font-medium text-ink dark:text-mist">
                                <a href="{{ route('transactions.show', $transaction) }}">{{ $transaction->title ?: ($transaction->category->name ?? __('transactions.no_category')) }}</a>
                                @if ($transaction->title)
                                    <p class="mt-1 text-xs font-normal text-muted dark:text-haze">{{ $transaction->category->name ?? __('transactions.no_category') }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-slateblue dark:text-haze">
                                {{ $transaction->account->name ?? '-' }}
                            </td>
                            <td class="px-5 py-4 text-slateblue dark:text-haze">
                                {{ $transaction->description ?: '-' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right font-semibold tabular-nums">
                                @if ($transaction->category && $transaction->category->type === 'income')
                                    <span class="text-income-text dark:text-income-bright">+ {{ \App\Support\Rupiah::format($transaction->amount) }}</span>
                                @else
                                    <span class="text-expense-text dark:text-expense-bright">- {{ \App\Support\Rupiah::format($transaction->amount) }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex items-center justify-end gap-4">
                                    <a href="{{ route('transactions.edit', $transaction) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('transactions.edit') }}</a>
                                    <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm(@js(__('transactions.confirm_delete')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-expense-text dark:text-expense-bright">{{ __('transactions.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                @if ($activeFilterCount > 0)
                                    <x-empty-state :title="__('transactions.empty_filtered')" :href="route('transactions.index')" :action="__('transactions.reset')" />
                                @else
                                    <x-empty-state :title="__('transactions.empty')" :href="route('transactions.create')" :action="__('transactions.empty_action')" />
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="border-t border-line px-5 py-4 dark:border-line-dark">
                {{ $transactions->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
