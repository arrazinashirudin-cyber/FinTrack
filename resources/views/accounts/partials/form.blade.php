<div>
    <form method="POST" action="{{ $action }}" class="flex flex-col gap-5" x-data="{ submitting: false }" x-on:submit="submitting = true">
        @csrf
        @if ($httpMethod)
            @method($httpMethod)
        @endif

        <div class="flex flex-col gap-1">
            <x-input-label for="name" :value="__('accounts.name')" />
            <x-text-input id="name" name="name" type="text" maxlength="100" :value="old('name', $account->name)" required autofocus />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="type" :value="__('accounts.type')" />
            <x-select id="type" name="type" required>
                @foreach (['cash', 'bank', 'ewallet', 'other'] as $type)
                    <option value="{{ $type }}" @selected(old('type', $account->type) === $type)>{{ __('accounts.types.'.$type) }}</option>
                @endforeach
            </x-select>
            <x-input-error :messages="$errors->get('type')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="opening_balance" :value="__('accounts.opening_balance')" />
            <x-text-input id="opening_balance" name="opening_balance" type="number" step="0.01" class="tabular-nums" :value="old('opening_balance', $account->opening_balance)" required />
            <x-input-error :messages="$errors->get('opening_balance')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="opening_balance_date" :value="__('accounts.opening_balance_date')" />
            <x-text-input id="opening_balance_date" name="opening_balance_date" type="date" min="2000-01-01" :value="old('opening_balance_date', optional($account->opening_balance_date)->toDateString())" required />
            <p class="text-sm text-muted dark:text-haze">{{ __('accounts.opening_hint') }}</p>
            <x-input-error :messages="$errors->get('opening_balance_date')" />
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <x-primary-button x-bind:disabled="submitting">
                <span x-show="!submitting">{{ __('accounts.save') }}</span>
                <span x-show="submitting" x-cloak>{{ __('accounts.saving') }}</span>
            </x-primary-button>
            <x-button variant="secondary" :href="route('accounts.index')">{{ __('accounts.cancel') }}</x-button>
        </div>
    </form>
</div>
