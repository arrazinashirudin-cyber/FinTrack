<form method="POST" action="{{ $action }}" class="flex flex-col gap-4" x-data="{ submitting: false }" x-on:submit="submitting = true">
    @csrf
    @if ($httpMethod)
        @method($httpMethod)
    @endif

    <div class="flex flex-col gap-1">
        <x-input-label for="category_id" :value="__('budgets.category')" />
        <x-select id="category_id" name="category_id" required>
            <option value="">{{ __('budgets.category') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $budget->category_id) === (string) $category->id)>
                    {{ $category->name }}@if (! $category->is_active) ({{ __('budgets.inactive') }}) @endif
                </option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('category_id')" />
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="flex flex-col gap-1">
            <x-input-label for="month" :value="__('budgets.month')" />
            <x-select id="month" name="month" required>
                @foreach ($monthOptions as $option)
                    <option value="{{ $option['value'] }}" @selected((int) old('month', $budget->month) === $option['value'])>{{ $option['label'] }}</option>
                @endforeach
            </x-select>
            <x-input-error :messages="$errors->get('month')" />
        </div>
        <div class="flex flex-col gap-1">
            <x-input-label for="year" :value="__('budgets.year')" />
            <x-select id="year" name="year" required>
                @foreach ($yearOptions as $option)
                    <option value="{{ $option }}" @selected((int) old('year', $budget->year) === $option)>{{ $option }}</option>
                @endforeach
            </x-select>
            <x-input-error :messages="$errors->get('year')" />
        </div>
    </div>

    <div class="flex flex-col gap-1">
        <x-input-label for="amount" :value="__('budgets.amount')" />
        <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" class="tabular-nums" :value="old('amount', $budget->amount)" required />
        <x-input-error :messages="$errors->get('amount')" />
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <x-primary-button x-bind:disabled="submitting">
            <span x-show="!submitting">{{ __('budgets.save') }}</span>
            <span x-show="submitting" x-cloak>{{ __('budgets.saving') }}</span>
        </x-primary-button>
        <x-button variant="ghost" :href="route('budgets.index')">{{ __('budgets.back') }}</x-button>
    </div>
</form>
