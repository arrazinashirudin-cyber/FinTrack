<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                {{ __('accounts.edit_title') }}
            </h2>
        </div>
    </x-slot>

    <x-card class="p-5 sm:p-6">
        @include('accounts.partials.form', [
            'action' => route('accounts.update', $account),
            'httpMethod' => 'PUT',
        ])
    </x-card>
</x-app-layout>
