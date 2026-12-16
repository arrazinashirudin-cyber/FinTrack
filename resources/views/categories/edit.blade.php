<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                {{ __('categories.edit_title') }}
            </h2>
        </div>
    </x-slot>

    <div class="flex max-w-3xl flex-col gap-4">
        <x-card class="p-5 sm:p-6">
            <form method="POST" action="{{ route('categories.update', $category) }}" class="flex flex-col gap-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 rounded-md bg-canvas p-4 sm:grid-cols-2 dark:bg-elevated">
                    <div>
                        <p class="text-xs font-medium text-muted dark:text-haze">{{ __('categories.type') }}</p>
                        <p class="mt-1 text-sm font-semibold text-ink dark:text-mist">
                            {{ $category->type === 'income' ? __('categories.income') : __('categories.expense') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted dark:text-haze">{{ __('categories.current_status') }}</p>
                        <p class="mt-1 text-sm font-semibold {{ $category->is_active ? 'text-income-text dark:text-income-bright' : 'text-slateblue dark:text-haze' }}">
                            {{ $category->is_active ? __('categories.active') : __('categories.inactive') }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-col gap-1">
                    <x-input-label for="name" :value="__('categories.name')" />
                    <x-text-input id="name" name="name" type="text" maxlength="100" :value="old('name', $category->name)" required autofocus />
                    <x-input-error :messages="$errors->get('name')" />
                    @if ($category->transactions_count > 0)
                        <p class="text-xs text-muted dark:text-haze">
                            {{ __('categories.used_notice', ['count' => $category->transactions_count]) }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-primary-button>{{ __('categories.save') }}</x-primary-button>
                    <x-button variant="secondary" :href="route('categories.index')">{{ __('categories.cancel') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card class="flex flex-wrap items-center justify-between gap-4 p-5">
            <form method="POST" action="{{ route('categories.toggle', $category) }}">
                @csrf
                @method('PATCH')
                <x-secondary-button type="submit">
                    {{ $category->is_active ? __('categories.deactivate_button') : __('categories.activate_button') }}
                </x-secondary-button>
            </form>

            <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm(@js(__('categories.confirm_delete')));">
                @csrf
                @method('DELETE')
                <x-danger-button>{{ __('categories.delete') }}</x-danger-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
