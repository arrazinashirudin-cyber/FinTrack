<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ __('transfers.index_title') }}
                </h2>
            </div>
            <x-button :href="route('transfers.create')">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('transfers.add') }}
            </x-button>
        </div>
    </x-slot>

    <x-card>
        <form method="GET" action="{{ route('transfers.index') }}" class="grid grid-cols-1 gap-4 border-b border-line px-4 py-4 sm:grid-cols-2 lg:grid-cols-4 dark:border-line-dark">
            <div class="flex flex-col gap-1 sm:col-span-2">
                <x-input-label for="q" :value="__('transfers.search')" />
                <x-text-input id="q" name="q" type="search" maxlength="100" :value="$filters['q']" :placeholder="__('transfers.search_placeholder')" />
            </div>
            <div class="flex flex-col gap-1">
                <x-input-label for="account_filter" :value="__('transfers.account')" />
                <x-select id="account_filter" name="account_id">
                    <option value="">{{ __('transfers.all_accounts') }}</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected($filters['account_id'] === (string) $account->id)>{{ $account->name }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex flex-col gap-1">
                <x-input-label for="from" :value="__('transfers.period_from')" />
                <x-text-input id="from" name="from" type="date" min="2000-01-01" :value="$filters['from']" />
            </div>
            <div class="flex flex-col gap-1">
                <x-input-label for="to" :value="__('transfers.period_to')" />
                <x-text-input id="to" name="to" type="date" min="2000-01-01" :value="$filters['to']" />
            </div>
            <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-4">
                <x-primary-button>{{ __('transfers.filter') }}</x-primary-button>
                <x-button variant="secondary" :href="route('transfers.index')">{{ __('transfers.reset') }}</x-button>
            </div>
            @if ($errors->any())
                <div class="sm:col-span-2 lg:col-span-4">
                    <x-error-state>{{ $errors->first() }}</x-error-state>
                </div>
            @endif
        </form>

        <div class="flex flex-col divide-y divide-line lg:hidden dark:divide-line-dark">
            @forelse ($transfers as $transfer)
                <article class="flex flex-col gap-3 px-4 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <a href="{{ route('transfers.show', $transfer) }}" class="font-medium text-ink dark:text-mist">{{ $transfer->title }}</a>
                            <p class="mt-1 text-sm text-muted dark:text-haze">{{ $transfer->transfer_date->format('d/m/Y') }}</p>
                            @if ($transfer->description)
                                <p class="mt-1 text-sm text-slateblue dark:text-haze">{{ $transfer->description }}</p>
                            @endif
                            <p class="mt-1 text-sm text-slateblue dark:text-haze">{{ $transfer->fromAccount->name ?? '-' }} → {{ $transfer->toAccount->name ?? '-' }}</p>
                        </div>
                        <p class="shrink-0 text-sm font-semibold tabular-nums text-ink dark:text-mist">{{ \App\Support\Rupiah::format($transfer->amount) }}</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <a href="{{ route('transfers.show', $transfer) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('transfers.view') }}</a>
                        <a href="{{ route('transfers.edit', $transfer) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('transfers.edit') }}</a>
                        <form method="POST" action="{{ route('transfers.destroy', $transfer) }}" onsubmit="return confirm(@js(__('transfers.confirm_delete')));">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-expense-text dark:text-[#E85D5D]">{{ __('transfers.delete') }}</button>
                        </form>
                    </div>
                </article>
            @empty
                @if ($hasActiveFilters)
                    <x-empty-state :title="__('transfers.empty_filtered')" :href="route('transfers.index')" :action="__('transfers.reset')" />
                @else
                    <x-empty-state :title="__('transfers.empty')" :href="route('transfers.create')" :action="__('transfers.empty_action')" />
                @endif
            @endforelse
        </div>

        <div class="hidden lg:block">
            <table class="w-full text-left text-sm">
                <thead class="text-xs font-medium uppercase tracking-wide text-muted dark:border-b dark:border-line-dark dark:bg-[#0E1013] dark:text-[11px] dark:tracking-[0.08em] dark:text-haze">
                    <tr>
                        <th class="px-5 py-3 font-medium">{{ __('transfers.date') }}</th>
                        <th class="px-5 py-3 font-medium">{{ __('transfers.title') }}</th>
                        <th class="px-5 py-3 font-medium">{{ __('transfers.from') }}</th>
                        <th class="px-5 py-3 font-medium">{{ __('transfers.to') }}</th>
                        <th class="px-5 py-3 text-right font-medium">{{ __('transfers.amount') }}</th>
                        <th class="px-5 py-3 text-right font-medium">{{ __('transfers.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line dark:divide-line-dark">
                    @forelse ($transfers as $transfer)
                        <tr class="dark:hover:bg-[#171A1F] dark:transition-colors">
                            <td class="whitespace-nowrap px-5 py-4 text-slateblue dark:text-haze">{{ $transfer->transfer_date->format('d/m/Y') }}</td>
                            <td class="px-5 py-4 font-medium text-ink dark:text-mist">
                                <a href="{{ route('transfers.show', $transfer) }}">{{ $transfer->title }}</a>
                                @if ($transfer->description)
                                    <p class="mt-1 text-xs font-normal text-muted dark:text-haze">{{ $transfer->description }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-slateblue dark:text-haze">{{ $transfer->fromAccount->name ?? '-' }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-slateblue dark:text-haze">{{ $transfer->toAccount->name ?? '-' }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-right font-semibold tabular-nums text-ink dark:text-mist">{{ \App\Support\Rupiah::format($transfer->amount) }}</td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex items-center justify-end gap-4">
                                    <a href="{{ route('transfers.edit', $transfer) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('transfers.edit') }}</a>
                                    <form method="POST" action="{{ route('transfers.destroy', $transfer) }}" onsubmit="return confirm(@js(__('transfers.confirm_delete')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-expense-text dark:text-expense-bright">{{ __('transfers.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                @if ($hasActiveFilters)
                    <x-empty-state :title="__('transfers.empty_filtered')" :href="route('transfers.index')" :action="__('transfers.reset')" />
                @else
                    <x-empty-state :title="__('transfers.empty')" :href="route('transfers.create')" :action="__('transfers.empty_action')" />
                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transfers->hasPages())
            <div class="border-t border-line px-5 py-4 dark:border-line-dark">
                {{ $transfers->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
