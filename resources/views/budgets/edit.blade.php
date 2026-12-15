<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">{{ __('budgets.edit_title') }}</h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('budgets.edit_subtitle') }}</p>
            </div>
            <form method="POST" action="{{ route('budgets.destroy', $budget) }}" onsubmit="return confirm(@js(__('budgets.confirm_delete')));">
                @csrf
                @method('DELETE')
                <x-danger-button>{{ __('budgets.delete') }}</x-danger-button>
            </form>
        </div>
    </x-slot>

    <x-card class="p-5 sm:p-6">
        @include('budgets.partials.form', [
            'action' => route('budgets.update', $budget),
            'httpMethod' => 'PUT',
        ])
    </x-card>
</x-app-layout>
