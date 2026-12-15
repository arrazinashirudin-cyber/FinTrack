<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">{{ __('transfers.edit_title') }}</h2>
            <p class="mt-1 text-sm text-muted dark:text-haze">{{ __('transfers.edit_subtitle') }}</p>
        </div>
    </x-slot>

    <div class="flex flex-col gap-4">
        <x-card class="p-5 sm:p-6">
            @include('transfers.form', [
                'action' => route('transfers.update', $transfer),
                'httpMethod' => 'PUT',
            ])
        </x-card>
        <form method="POST" action="{{ route('transfers.destroy', $transfer) }}" onsubmit="return confirm(@js(__('transfers.confirm_delete')));">
            @csrf
            @method('DELETE')
            <x-danger-button>{{ __('transfers.delete') }}</x-danger-button>
        </form>
    </div>
</x-app-layout>
