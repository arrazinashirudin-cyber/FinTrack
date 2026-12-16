<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                {{ __('categories.create_title') }}
            </h2>
        </div>
    </x-slot>

    <x-card class="p-5 sm:p-6">
        <form method="POST" action="{{ route('categories.store') }}" class="flex flex-col gap-5">
            @csrf

            <div class="flex flex-col gap-1">
                <x-input-label for="category_type" :value="__('categories.type')" />
                <x-select id="category_type" name="type" required>
                    <option value="income" @selected($selectedType === 'income')>{{ __('categories.income') }}</option>
                    <option value="expense" @selected($selectedType === 'expense')>{{ __('categories.expense') }}</option>
                </x-select>
                <x-input-error :messages="$errors->get('type')" />
            </div>

            <div class="flex flex-col gap-1">
                <x-input-label for="name" :value="__('categories.name')" />
                <x-text-input id="name" name="name" type="text" maxlength="100" :value="old('name', $category->name)" required autofocus />
                <x-input-error :messages="$errors->get('name')" />
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <x-primary-button>{{ __('categories.save') }}</x-primary-button>
                <x-button variant="secondary" :href="route('categories.index')">{{ __('categories.cancel') }}</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
