<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ __('accounts.index_title') }}
                </h2>
            </div>

            <x-button :href="route('accounts.create')">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('accounts.add') }}
            </x-button>
        </div>
    </x-slot>

    <div class="flex flex-col gap-6">
        <article class="rounded-lg border border-line bg-ink p-5 text-white dark:rounded-none dark:border-x-0 dark:border-t-0 dark:border-b dark:border-line-dark dark:bg-transparent dark:px-0 dark:pb-6 dark:pt-1 dark:text-mist">
            <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('accounts.total_active') }}</p>
            @php
                $totalCents = \App\Support\Rupiah::toCents($activeTotal);
            @endphp
            <p @class([
                'mt-2 text-3xl font-semibold tracking-tight tabular-nums dark:text-[2rem]',
                'text-income-bright dark:text-[#2ECC85]' => $totalCents > 0,
                'text-expense-bright dark:text-[#E85D5D]' => $totalCents < 0,
            ])>
                {{ \App\Support\Rupiah::format($activeTotal) }}
            </p>
        </article>

        <x-card>
            <div class="flex flex-col divide-y divide-line lg:hidden dark:divide-line-dark">
                @forelse ($accounts as $account)
                    @php
                        $balance = $balances[$account->id] ?? '0.00';
                        $cents = \App\Support\Rupiah::toCents($balance);
                    @endphp
                    <div class="flex flex-col gap-3 px-4 py-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <a href="{{ route('accounts.show', $account) }}" class="font-medium text-ink dark:text-mist">{{ $account->name }}</a>
                                <p class="mt-1 text-xs text-muted dark:text-haze">{{ __('accounts.types.'.$account->type) }}</p>
                            </div>
                            <x-badge :tone="$account->archived_at ? 'neutral' : 'info'">
                                {{ $account->archived_at ? __('accounts.archived') : __('accounts.active') }}
                            </x-badge>
                        </div>
                        <p @class([
                            'text-base font-semibold tabular-nums',
                            'text-income-text dark:text-income-bright' => $cents > 0,
                            'text-expense-text dark:text-expense-bright' => $cents < 0,
                            'text-ink dark:text-mist' => $cents === 0,
                        ])>{{ \App\Support\Rupiah::format($balance) }}</p>
                        @include('accounts.partials.actions', ['account' => $account])
                    </div>
                @empty
                    <x-empty-state :title="__('accounts.empty')" :href="route('accounts.create')" :action="__('accounts.add')" />
                @endforelse
            </div>

            <div class="hidden lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs font-medium uppercase tracking-wide text-muted dark:border-b dark:border-line-dark dark:bg-[#0E1013] dark:text-[11px] dark:tracking-[0.08em] dark:text-haze">
                        <tr>
                            <th class="px-5 py-3 font-medium">{{ __('accounts.name') }}</th>
                            <th class="px-5 py-3 font-medium">{{ __('accounts.type') }}</th>
                            <th class="px-5 py-3 font-medium">{{ __('accounts.current_balance') }}</th>
                            <th class="px-5 py-3 font-medium">{{ __('accounts.status') }}</th>
                            <th class="px-5 py-3 text-right font-medium">{{ __('accounts.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line dark:divide-line-dark">
                        @forelse ($accounts as $account)
                            @php
                                $balance = $balances[$account->id] ?? '0.00';
                                $cents = \App\Support\Rupiah::toCents($balance);
                            @endphp
                            <tr class="dark:hover:bg-[#171A1F] dark:transition-colors">
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-ink dark:text-mist">
                                    <a href="{{ route('accounts.show', $account) }}">{{ $account->name }}</a>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slateblue dark:text-haze">{{ __('accounts.types.'.$account->type) }}</td>
                                <td @class([
                                    'whitespace-nowrap px-5 py-4 font-semibold tabular-nums',
                                    'text-income-text dark:text-income-bright' => $cents > 0,
                                    'text-expense-text dark:text-expense-bright' => $cents < 0,
                                    'text-ink dark:text-mist' => $cents === 0,
                                ])>{{ \App\Support\Rupiah::format($balance) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <x-badge :tone="$account->archived_at ? 'neutral' : 'info'">
                                        {{ $account->archived_at ? __('accounts.archived') : __('accounts.active') }}
                                    </x-badge>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end">
                                        @include('accounts.partials.actions', ['account' => $account])
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-empty-state :title="__('accounts.empty')" :href="route('accounts.create')" :action="__('accounts.add')" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-app-layout>
