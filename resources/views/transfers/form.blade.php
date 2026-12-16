<div>
    <form method="POST" action="{{ $action }}" class="flex flex-col gap-5" x-data="{ submitting: false }" x-on:submit="submitting = true">
        @csrf
        @if ($httpMethod)
            @method($httpMethod)
        @endif

        @if (session('transfer_warning'))
            <div class="flex gap-3 rounded-lg border border-warning/40 bg-warning-soft px-4 py-3 text-sm text-warning-ink dark:border-warning/40 dark:bg-warning-dark dark:text-warning-bright" role="alert">
                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                <p>{{ session('transfer_warning') }}</p>
            </div>
        @endif

        <div class="flex flex-col gap-1">
            <x-input-label for="from_account_id" :value="__('transfers.from')" />
            <x-select id="from_account_id" name="from_account_id" required>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected((string) old('from_account_id', $transfer->from_account_id) === (string) $account->id)>
                        {{ $account->name }}{{ $account->archived_at ? ' '.__('transfers.archived_suffix') : '' }}
                    </option>
                @endforeach
            </x-select>
            <x-input-error :messages="$errors->get('from_account_id')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="to_account_id" :value="__('transfers.to')" />
            <x-select id="to_account_id" name="to_account_id" required>
                <option value="">{{ __('transfers.to') }}</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected((string) old('to_account_id', $transfer->to_account_id) === (string) $account->id)>
                        {{ $account->name }}{{ $account->archived_at ? ' '.__('transfers.archived_suffix') : '' }}
                    </option>
                @endforeach
            </x-select>
            <x-input-error :messages="$errors->get('to_account_id')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="amount" :value="__('transfers.amount')" />
            <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" class="tabular-nums" :value="old('amount', $transfer->amount)" required />
            <x-input-error :messages="$errors->get('amount')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="title" :value="__('transfers.title')" />
            <x-text-input id="title" name="title" type="text" maxlength="120" :value="old('title', $transfer->title)" required />
            <x-input-error :messages="$errors->get('title')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="transfer_date" :value="__('transfers.date')" />
            <x-text-input id="transfer_date" name="transfer_date" type="date" min="2000-01-01" :value="old('transfer_date', optional($transfer->transfer_date)->format('Y-m-d'))" required />
            <x-input-error :messages="$errors->get('transfer_date')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="description" :value="__('transfers.description')" />
            <textarea id="description" name="description" rows="3" class="block w-full min-h-11 rounded-md border-line bg-surface px-3 py-2 text-base text-ink shadow-none focus:border-accent focus:ring-accent dark:rounded-[6px] dark:border-line-dark dark:bg-[#0E1013] dark:text-mist dark:focus:border-[#6C7484] dark:focus:ring-[#6C7484]/25">{{ old('description', $transfer->description) }}</textarea>
            <x-input-error :messages="$errors->get('description')" />
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if (session('transfer_warning'))
                <input type="hidden" name="confirm_negative" value="1">
                <x-primary-button x-bind:disabled="submitting">
                    <span x-show="!submitting">{{ __('transfers.confirm_save') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('transfers.saving') }}</span>
                </x-primary-button>
            @else
                <x-primary-button x-bind:disabled="submitting">
                    <span x-show="!submitting">{{ __('transfers.save') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('transfers.saving') }}</span>
                </x-primary-button>
            @endif
            <x-button variant="secondary" :href="route('transfers.index')">{{ __('transfers.cancel') }}</x-button>
        </div>
    </form>
</div>
