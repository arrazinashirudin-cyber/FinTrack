<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">{{ __('budgets.create_title') }}</h2>
            <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('budgets.create_subtitle') }}</p>
        </div>
    </x-slot>

    <x-card class="p-5 sm:p-6">
        @include('budgets.partials.form', [
            'action' => route('budgets.store'),
            'httpMethod' => null,
        ])
    </x-card>
</x-app-layout>
