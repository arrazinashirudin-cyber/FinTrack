<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                {{ __('transactions.create_title') }}
            </h2>
            <p class="mt-1 text-sm text-muted dark:text-haze">
                {{ __('transactions.create_subtitle') }}
            </p>
        </div>
    </x-slot>

    <x-card class="p-5 sm:p-6">
        @include('transactions.form', [
            'action' => route('transactions.store'),
            'httpMethod' => null,
            'submitLabel' => __('transactions.save'),
        ])
    </x-card>
</x-app-layout>
