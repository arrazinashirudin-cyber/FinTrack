<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ $account->name }}
                </h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">
                    {{ __('accounts.types.'.$account->type) }}
                </p>
            </div>
            <x-button variant="secondary" :href="route('accounts.index')">{{ __('accounts.back') }}</x-button>
        </div>
    </x-slot>

    <div class="flex flex-col gap-6">
        @php
            $cents = \App\Support\Rupiah::toCents($balance);
        @endphp
        <article class="rounded-lg border border-line bg-ink p-5 text-white dark:rounded-none dark:border-x-0 dark:border-t-0 dark:border-b dark:border-line-dark dark:bg-transparent dark:px-0 dark:pb-6 dark:pt-1 dark:text-mist">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('accounts.current_balance') }}</p>
                    <p @class([
                        'mt-2 text-3xl font-semibold tracking-tight tabular-nums dark:text-[2rem]',
                        'text-income-bright dark:text-[#2ECC85]' => $cents > 0,
                        'text-expense-bright dark:text-[#E85D5D]' => $cents < 0,
                    ])>{{ \App\Support\Rupiah::format($balance) }}</p>
                </div>
                <x-badge :tone="$account->archived_at ? 'neutral' : 'info'">
                    {{ $account->archived_at ? __('accounts.archived') : __('accounts.active') }}
                </x-badge>
            </div>
            <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-white/15 pt-4 sm:grid-cols-2 dark:border-line-dark">
                <div>
                    <dt class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('accounts.opening_balance') }}</dt>
                    <dd class="mt-1 text-sm font-semibold tabular-nums">{{ \App\Support\Rupiah::format($account->opening_balance) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('accounts.opening_balance_date') }}</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $account->opening_balance_date->translatedFormat('d M Y') }}</dd>
                </div>
            </dl>
        </article>

        @if ($hasHistory)
            <p class="text-sm text-muted dark:text-haze">{{ __('accounts.kept_history') }}</p>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            <x-button variant="secondary" :href="route('accounts.edit', $account)">{{ __('accounts.edit') }}</x-button>
            @if ($account->archived_at)
                <form method="POST" action="{{ route('accounts.restore', $account) }}">
                    @csrf
                    @method('PATCH')
                    <x-primary-button>{{ __('accounts.restore') }}</x-primary-button>
                </form>
            @else
                <form method="POST" action="{{ route('accounts.archive', $account) }}" onsubmit="return confirm(@js(__('accounts.confirm_archive')));">
                    @csrf
                    @method('PATCH')
                    <x-button variant="secondary">{{ __('accounts.archive') }}</x-button>
                </form>
            @endif
        </div>

        <x-card>
            <div class="border-b border-line px-5 py-4 dark:border-line-dark">
                <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('accounts.history') }}</h3>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('accounts.history_hint') }}</p>
            </div>

            <form method="GET" action="{{ route('accounts.show', $account) }}" class="grid grid-cols-1 gap-4 border-b border-line px-5 py-4 sm:grid-cols-2 lg:grid-cols-4 dark:border-line-dark">
                <div class="flex flex-col gap-1 sm:col-span-2 lg:col-span-2">
                    <x-input-label for="q" :value="__('accounts.search')" />
                    <x-text-input id="q" name="q" type="search" maxlength="100" :value="$filters['q']" :placeholder="__('accounts.search_placeholder')" />
                </div>
                <div class="flex flex-col gap-1">
                    <x-input-label for="from" :value="__('accounts.from')" />
                    <x-text-input id="from" name="from" type="date" min="2000-01-01" :value="$filters['from']" />
                </div>
                <div class="flex flex-col gap-1">
                    <x-input-label for="to" :value="__('accounts.to')" />
                    <x-text-input id="to" name="to" type="date" min="2000-01-01" :value="$filters['to']" />
                </div>
                <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-4">
                    <x-primary-button>{{ __('accounts.filter') }}</x-primary-button>
                    <x-button variant="secondary" :href="route('accounts.show', $account)">{{ __('accounts.reset') }}</x-button>
                </div>
                @if ($errors->any())
                    <div class="sm:col-span-2 lg:col-span-4">
                        <x-error-state>{{ $errors->first() }}</x-error-state>
                    </div>
                @endif
            </form>

            <div class="flex flex-col divide-y divide-line lg:hidden dark:divide-line-dark">
                @forelse ($entries as $entry)
                    <div class="flex flex-col gap-2 px-4 py-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-medium text-ink dark:text-mist">{{ $entry['label'] }}</p>
                                <p class="mt-1 text-xs text-muted dark:text-haze">{{ $entry['date'] }} · {{ __('accounts.kinds.'.$entry['kind']) }}</p>
                            </div>
                            <p @class([
                                'font-semibold tabular-nums',
                                'text-income-text dark:text-income-bright' => $entry['direction'] === 'in',
                                'text-expense-text dark:text-expense-bright' => $entry['direction'] === 'out',
                            ])>{{ \App\Support\Rupiah::format($entry['amount']) }}</p>
                        </div>
                        @if ($entry['note'])
                            <p class="text-sm text-slateblue dark:text-haze">{{ $entry['note'] }}</p>
                        @endif
                        @unless ($entry['counts'])
                            <x-badge tone="warning">{{ __('accounts.excluded') }}</x-badge>
                        @endunless
                    </div>
                @empty
                    <x-empty-state :title="__('accounts.empty_activity')" />
                @endforelse
            </div>

            <div class="hidden lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs font-medium uppercase tracking-wide text-muted dark:text-haze">
                        <tr>
                            <th class="px-5 py-3 font-medium">{{ __('accounts.date') }}</th>
                            <th class="px-5 py-3 font-medium">{{ __('accounts.activity') }}</th>
                            <th class="px-5 py-3 text-right font-medium">{{ __('accounts.amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line dark:divide-line-dark">
                        @forelse ($entries as $entry)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 text-slateblue dark:text-haze">{{ $entry['date'] }}</td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-ink dark:text-mist">{{ $entry['label'] }}</p>
                                    <p class="mt-1 text-xs text-muted dark:text-haze">{{ __('accounts.kinds.'.$entry['kind']) }}</p>
                                    @if ($entry['note'])
                                        <p class="mt-1 text-sm text-slateblue dark:text-haze">{{ $entry['note'] }}</p>
                                    @endif
                                    @unless ($entry['counts'])
                                        <x-badge tone="warning" class="mt-2">{{ __('accounts.excluded') }}</x-badge>
                                    @endunless
                                </td>
                                <td @class([
                                    'whitespace-nowrap px-5 py-4 text-right font-semibold tabular-nums',
                                    'text-income-text dark:text-income-bright' => $entry['direction'] === 'in',
                                    'text-expense-text dark:text-expense-bright' => $entry['direction'] === 'out',
                                ])>{{ \App\Support\Rupiah::format($entry['amount']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">
                                    <x-empty-state :title="__('accounts.empty_activity')" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-app-layout>
