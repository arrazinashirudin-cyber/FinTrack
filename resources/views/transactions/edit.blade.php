<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                {{ __('transactions.edit_title') }}
            </h2>
            <p class="mt-1 text-sm text-muted dark:text-haze">
                {{ __('transactions.edit_subtitle') }}
            </p>
        </div>
    </x-slot>

    <div class="flex flex-col gap-4">
        <x-card class="p-5 sm:p-6">
            @include('transactions.form', [
                'action' => route('transactions.update', $transaction),
                'httpMethod' => 'PUT',
                'submitLabel' => __('transactions.save'),
            ])
        </x-card>

        <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm(@js(__('transactions.confirm_delete')));">
            @csrf
            @method('DELETE')
            <x-danger-button>{{ __('transactions.delete') }}</x-danger-button>
        </form>
    </div>
</x-app-layout>
