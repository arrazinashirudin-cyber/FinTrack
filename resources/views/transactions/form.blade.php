<div>
    <form method="POST" action="{{ $action }}" class="flex flex-col gap-5" x-data="{ submitting: false }" x-on:submit="submitting = true">
        @csrf
        @if ($httpMethod)
            @method($httpMethod)
        @endif

        <div class="flex flex-col gap-1">
            <x-input-label for="transaction_type" :value="__('transactions.type')" />
            <x-select id="transaction_type" name="type" required>
                <option value="income" @selected($selectedType === 'income')>{{ __('transactions.income') }}</option>
                <option value="expense" @selected($selectedType === 'expense')>{{ __('transactions.expense') }}</option>
            </x-select>
            <x-input-error :messages="$errors->get('type')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="category_id" :value="__('transactions.category')" />
            <x-select id="category_id" name="category_id" required>
                @forelse ($categories as $category)
                    <option value="{{ $category->id }}" data-type="{{ $category->type }}" @selected((string) old('category_id', $transaction->category_id) === (string) $category->id)>
                        {{ $category->name }}{{ $category->is_active ? '' : ' '.__('transactions.inactive_suffix') }}
                    </option>
                @empty
                    <option value="" disabled>{{ __('transactions.no_category') }}</option>
                @endforelse
            </x-select>
            <p id="no_category_notice" class="hidden text-sm text-warning-text dark:text-warning-bright">
                {{ __('transactions.no_category_notice') }}
                <a href="{{ route('categories.index') }}" class="font-medium underline">{{ __('transactions.manage_categories') }}</a>
            </p>
            <x-input-error :messages="$errors->get('category_id')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="account_id" :value="__('transactions.account')" />
            <x-select id="account_id" name="account_id" required>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected((string) old('account_id', $transaction->account_id) === (string) $account->id)>
                        {{ $account->name }}{{ $account->archived_at ? ' '.__('transactions.archived_suffix') : '' }}
                    </option>
                @endforeach
            </x-select>
            <x-input-error :messages="$errors->get('account_id')" />
        </div>

        <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-3">
                <x-input-label for="amount" :value="__('transactions.amount')" />
                <button type="button" id="calculator-toggle" aria-expanded="false" aria-controls="transaction-calculator" class="inline-flex min-h-11 items-center gap-2 rounded-md border border-line bg-surface px-3 text-sm font-medium text-ink transition hover:bg-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink dark:border-line-dark dark:bg-elevated dark:text-mist dark:hover:bg-[#23272F] dark:focus-visible:outline-mist">
                    <span aria-hidden="true">±</span>
                    {{ __('transactions.calculator.open') }}
                </button>
            </div>
            <x-text-input id="amount" name="amount" type="text" inputmode="decimal" maxlength="20" data-amount-input class="tabular-nums" :value="old('amount', $transaction->amount)" required />
            <x-input-error :messages="$errors->get('amount')" />

            <section id="transaction-calculator" aria-label="{{ __('transactions.calculator.title') }}" class="mt-2 hidden rounded-lg border border-line bg-canvas p-3 dark:border-line-dark dark:bg-[#111317]" data-max-amount="9999999999999.99" data-error-invalid="{{ __('transactions.calculator.invalid') }}" data-error-zero="{{ __('transactions.calculator.divide_by_zero') }}" data-error-range="{{ __('transactions.calculator.out_of_range') }}" data-error-result="{{ __('transactions.calculator.invalid_result') }}">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1 text-right" aria-live="polite" aria-atomic="true">
                        <p id="calculator-expression" class="min-h-5 break-all text-sm tabular-nums text-muted dark:text-haze"></p>
                        <p id="calculator-result" class="min-h-8 break-all text-xl font-semibold tabular-nums text-ink dark:text-mist">0</p>
                        <p id="calculator-error" class="min-h-5 text-xs text-ink dark:text-mist" role="status"></p>
                    </div>
                    <button type="button" id="calculator-close" class="inline-flex size-11 shrink-0 items-center justify-center rounded-md text-muted hover:bg-surface focus-visible:outline-2 focus-visible:outline-ink dark:text-haze dark:hover:bg-elevated dark:focus-visible:outline-mist" aria-label="{{ __('transactions.calculator.close') }}">×</button>
                </div>

                <div class="grid grid-cols-4 gap-2" aria-label="{{ __('transactions.calculator.keypad') }}">
                    @foreach (['7', '8', '9', 'delete', '4', '5', '6', '/', '1', '2', '3', '*', '0', '.', 'clear', '-', '+'] as $key)
                        <button type="button" data-calculator-key="{{ $key }}" class="min-h-11 rounded-md border border-line bg-surface text-base font-medium text-ink transition hover:bg-[#ECEEF1] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink dark:border-line-dark dark:bg-elevated dark:text-mist dark:hover:bg-[#292D35] dark:focus-visible:outline-mist {{ in_array($key, ['+', '-', '*', '/', 'delete', 'clear'], true) ? 'text-sm' : '' }}">
                            @switch($key)
                                @case('delete') {{ __('transactions.calculator.delete') }} @break
                                @case('clear') {{ __('transactions.calculator.clear') }} @break
                                @case('*') × @break
                                @case('/') ÷ @break
                                @case('.') , @break
                                @default {{ $key }}
                            @endswitch
                        </button>
                    @endforeach
                    <button type="button" id="calculator-use-result" disabled class="col-span-4 min-h-11 rounded-md bg-ink px-4 text-sm font-semibold text-white transition hover:bg-[#363B44] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink disabled:cursor-not-allowed disabled:opacity-40 dark:bg-mist dark:text-ink dark:hover:bg-white dark:focus-visible:outline-mist">
                        {{ __('transactions.calculator.use_result') }}
                    </button>
                </div>
                <p class="mt-2 text-xs text-muted dark:text-haze">{{ __('transactions.calculator.keyboard_hint') }}</p>
            </section>
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="title" :value="__('transactions.title')" />
            <x-text-input id="title" name="title" type="text" maxlength="120" :value="old('title', $transaction->title)" />
            <x-input-error :messages="$errors->get('title')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="transaction_date" :value="__('transactions.date')" />
            <x-text-input id="transaction_date" name="transaction_date" type="date" min="2000-01-01" :value="old('transaction_date', optional($transaction->transaction_date)->format('Y-m-d'))" required />
            <x-input-error :messages="$errors->get('transaction_date')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="description" :value="__('transactions.description')" />
            <textarea id="description" name="description" rows="3" class="block w-full min-h-11 rounded-md border-line bg-surface px-3 py-2 text-base text-ink shadow-none focus:border-accent focus:ring-accent dark:rounded-[6px] dark:border-line-dark dark:bg-[#0E1013] dark:text-mist dark:focus:border-[#6C7484] dark:focus:ring-[#6C7484]/25">{{ old('description', $transaction->description) }}</textarea>
            <x-input-error :messages="$errors->get('description')" />
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <x-primary-button x-bind:disabled="submitting">
                <span x-show="!submitting">{{ $submitLabel }}</span>
                <span x-show="submitting" x-cloak>{{ __('transactions.saving') }}</span>
            </x-primary-button>
            <x-button variant="secondary" :href="route('transactions.index')">{{ __('transactions.cancel') }}</x-button>
        </div>
    </form>
</div>

<script>
    (() => {
        const typeInput = document.getElementById('transaction_type');
        const categoryInput = document.getElementById('category_id');
        const noCategoryNotice = document.getElementById('no_category_notice');

        if (!typeInput || !categoryInput) {
            return;
        }

        const syncCategories = () => {
            const selectedType = typeInput.value;
            let selectionStillValid = false;
            let matchingCount = 0;

            Array.from(categoryInput.options).forEach((option) => {
                const matches = option.dataset.type === selectedType;
                option.hidden = !matches;
                option.disabled = !matches;

                if (matches) {
                    matchingCount++;
                }

                if (matches && option.value === categoryInput.value) {
                    selectionStillValid = true;
                }
            });

            if (noCategoryNotice) {
                noCategoryNotice.classList.toggle('hidden', matchingCount > 0);
            }

            if (selectionStillValid) {
                return;
            }

            const firstMatch = Array.from(categoryInput.options).find((option) => !option.disabled && option.value !== '');
            categoryInput.value = firstMatch ? firstMatch.value : '';
        };

        typeInput.addEventListener('change', syncCategories);
        syncCategories();
    })();
</script>
