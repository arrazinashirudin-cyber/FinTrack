<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">{{ $transfer->title }}</h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('transfers.show_title') }}</p>
            </div>
            <x-button variant="secondary" :href="route('transfers.index')">{{ __('transfers.back') }}</x-button>
        </div>
    </x-slot>

    <div class="flex flex-col gap-6">
        <article class="rounded-lg border border-line bg-ink p-5 text-white dark:rounded-none dark:border-x-0 dark:border-t-0 dark:border-b dark:border-line-dark dark:bg-transparent dark:px-0 dark:pb-6 dark:pt-1 dark:text-mist">
            <p class="text-xs font-medium text-silver dark:text-[11px] dark:uppercase dark:tracking-[0.08em] dark:text-haze">{{ __('transfers.amount') }}</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight tabular-nums dark:text-[2rem]">{{ \App\Support\Rupiah::format($transfer->amount) }}</p>
        </article>

        <x-card class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
            <div>
                <p class="text-xs font-medium text-muted dark:text-haze">{{ __('transfers.from') }}</p>
                <p class="mt-1 font-medium text-ink dark:text-mist">{{ $transfer->fromAccount->name ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-muted dark:text-haze">{{ __('transfers.to') }}</p>
                <p class="mt-1 font-medium text-ink dark:text-mist">{{ $transfer->toAccount->name ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-muted dark:text-haze">{{ __('transfers.date') }}</p>
                <p class="mt-1 font-medium text-ink dark:text-mist">{{ $transfer->transfer_date->format('d/m/Y') }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-muted dark:text-haze">{{ __('transfers.description') }}</p>
                <p class="mt-1 text-ink dark:text-mist">{{ $transfer->description ?: __('transfers.no_description') }}</p>
            </div>
        </x-card>

        <div class="flex flex-wrap items-center gap-3">
            <x-button :href="route('transfers.edit', $transfer)">{{ __('transfers.edit') }}</x-button>
            <form method="POST" action="{{ route('transfers.destroy', $transfer) }}" onsubmit="return confirm(@js(__('transfers.confirm_delete')));">
                @csrf
                @method('DELETE')
                <x-danger-button>{{ __('transfers.delete') }}</x-danger-button>
            </form>
        </div>
    </div>
</x-app-layout>
