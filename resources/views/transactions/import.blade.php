<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ __('transactions.import_title') }}
                </h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">
                    {{ __('transactions.import_subtitle') }}
                </p>
            </div>
            <x-button variant="secondary" :href="route('transactions.index')">
                <x-icon name="chevron-left" class="h-4 w-4" />
                {{ __('transactions.back') }}
            </x-button>
        </div>
    </x-slot>

    <x-card class="p-5 sm:p-6">
        <form method="POST" action="{{ route('transactions.import') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
            @csrf

            <div class="flex flex-col gap-2">
                <x-input-label for="csv_file" :value="__('transactions.import_title')" />
                <input id="csv_file" name="csv_file" type="file" accept=".csv,.txt,text/csv,text/plain" required class="block min-h-11 w-full rounded-md border border-line bg-surface text-sm text-ink file:mr-4 file:min-h-11 file:border-0 file:border-r file:border-line file:bg-canvas file:px-4 file:text-sm file:font-medium file:text-ink focus:border-accent focus:ring-accent dark:border-line-dark dark:bg-[#0E1013] dark:text-mist dark:file:border-line-dark dark:file:bg-elevated dark:file:text-mist" />
                <x-input-error :messages="$errors->get('csv_file')" />
                <p class="text-sm text-muted dark:text-haze">{{ __('transactions.import_file_size') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <x-primary-button>{{ __('transactions.import_continue') }}</x-primary-button>
                <x-button variant="secondary" :href="route('transactions.index')">{{ __('transactions.cancel') }}</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
