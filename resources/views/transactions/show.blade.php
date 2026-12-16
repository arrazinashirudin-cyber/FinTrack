<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ $transaction->title ?: ($transaction->category->name ?? __('transactions.no_category')) }}
                </h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">
                    {{ __('transactions.show_title') }}
                </p>
            </div>
            <x-button variant="secondary" :href="route('transactions.index')">{{ __('transactions.back') }}</x-button>
        </div>
    </x-slot>

    <div class="flex flex-col gap-6">
        <article class="rounded-lg border border-line bg-ink p-5 text-white dark:rounded-none dark:border-x-0 dark:border-t-0 dark:border-b dark:border-line-dark dark:bg-transparent dark:px-0 dark:pb-6 dark:pt-1 dark:text-mist">
            <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('transactions.amount') }}</p>
            <p @class([
                'mt-2 text-3xl font-semibold tracking-tight tabular-nums',
                'text-income-bright dark:text-[#2ECC85]' => $transaction->category?->type === 'income',
                'text-expense-bright dark:text-[#E85D5D]' => $transaction->category?->type !== 'income',
            ])>
                {{ $transaction->category?->type === 'income' ? '+' : '-' }} {{ \App\Support\Rupiah::format($transaction->amount) }}
            </p>
            <p class="mt-2 text-sm text-silver dark:text-haze">{{ $transaction->category?->type === 'income' ? __('transactions.income') : __('transactions.expense') }}</p>
        </article>

        <x-card class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
            <div>
                <p class="text-xs font-medium text-muted dark:text-haze">{{ __('transactions.title') }}</p>
                <p class="mt-1 font-medium text-ink dark:text-mist">{{ $transaction->title ?: '-' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-muted dark:text-haze">{{ __('transactions.category') }}</p>
                <p class="mt-1 font-medium text-ink dark:text-mist">{{ $transaction->category->name ?? __('transactions.no_category') }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-muted dark:text-haze">{{ __('transactions.account') }}</p>
                <p class="mt-1 font-medium text-ink dark:text-mist">{{ $transaction->account->name ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-muted dark:text-haze">{{ __('transactions.date') }}</p>
                <p class="mt-1 font-medium text-ink dark:text-mist">{{ $transaction->transaction_date->format('d/m/Y') }}</p>
            </div>
            <div class="sm:col-span-2">
                <p class="text-xs font-medium text-muted dark:text-haze">{{ __('transactions.description') }}</p>
                <p class="mt-1 text-ink dark:text-mist">{{ $transaction->description ?: __('transactions.no_description') }}</p>
            </div>
        </x-card>

        <div class="flex flex-wrap items-center gap-3">
            <x-button :href="route('transactions.edit', $transaction)">{{ __('transactions.edit') }}</x-button>
            <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm(@js(__('transactions.confirm_delete')));">
                @csrf
                @method('DELETE')
                <x-danger-button>{{ __('transactions.delete') }}</x-danger-button>
            </form>
        </div>
    </div>
</x-app-layout>
