<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col items-start justify-between gap-3 w-full">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ __('transactions.import_confirm_title') }}
                </h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">
                    {{ $filename }}
                </p>
            </div>
            <x-button :href="route('transactions.import')">
                <x-icon name="chevron-left" class="h-4 w-4" />
                {{ __('transactions.back') }}
            </x-button>
        </div>
    </x-slot>

    <x-card class="p-5 sm:p-6">
        <!-- Summary cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4 mb-6">
            <div class="bg-canvas/50 dark:bg-elevated/50 rounded-lg p-4 border border-line dark:border-line-dark">
                <p class="text-xs font-medium text-muted dark:text-haze uppercase tracking-wide">{{ __('transactions.import_total_rows') }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-ink dark:text-mist">{{ $total_rows }}</p>
            </div>
            <div class="bg-canvas/50 dark:bg-elevated/50 rounded-lg p-4 border border-line dark:border-line-dark">
                <p class="text-xs font-medium text-income-text dark:text-income-bright uppercase tracking-wide">{{ __('transactions.import_valid_rows') }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-income-text dark:text-income-bright">{{ $valid_count }}</p>
            </div>
            <div class="bg-canvas/50 dark:bg-elevated/50 rounded-lg p-4 border border-line dark:border-line-dark">
                <p class="text-xs font-medium text-muted dark:text-haze uppercase tracking-wide">{{ __('transactions.import_duplicate_rows') }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-slateblue dark:text-mist">{{ $duplicate_count }}</p>
            </div>
            <div class="bg-canvas/50 dark:bg-elevated/50 rounded-lg p-4 border border-line dark:border-line-dark">
                <p class="text-xs font-medium text-expense-text dark:text-expense-bright uppercase tracking-wide">{{ __('transactions.import_invalid_rows') }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-expense-text dark:text-expense-bright">{{ $invalid_count }}</p>
            </div>
        </div>

        @if ($preOpeningCount > 0)
            <div class="mb-6 rounded-lg border border-line bg-canvas p-4 text-sm text-ink dark:border-line-dark dark:bg-elevated dark:text-mist">
                {{ __('transactions.import_pre_opening_warning', ['count' => $preOpeningCount, 'accounts' => $preOpeningAccounts]) }}
            </div>
        @endif

        <!-- Totals -->
        <div class="flex justify-between items-center mb-6 p-4 bg-canvas/50 dark:bg-elevated/50 rounded-lg border border-line dark:border-line-dark">
            <div>
                <p class="text-sm font-medium text-ink dark:text-mist">{{ __('transactions.import_total_income') }}</p>
                <p class="text-lg font-semibold tabular-nums text-income-text dark:text-income-bright">
                    + {{ \App\Support\Rupiah::format($income_total) }}
                </p>
            </div>
            <div>
                <p class="text-sm font-medium text-ink dark:text-mist">{{ __('transactions.import_total_expense') }}</p>
                <p class="text-lg font-semibold tabular-nums text-expense-text dark:text-expense-bright">
                    - {{ \App\Support\Rupiah::format($expense_total) }}
                </p>
            </div>
        </div>

        <!-- Invalid rows preview -->
        @if ($invalid_count > 0)
            <div class="mb-6">
                <h3 class="text-base font-semibold text-ink dark:text-mist mb-3">
                    {{ __('transactions.import_invalid_rows_title', ['count' => $invalid_count]) }}
                </h3>
                <div class="overflow-x-auto border border-line rounded-lg dark:border-line-dark">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-expense-text/10 dark:bg-expense-text/20">
                            <tr>
                                <th class="px-4 py-3 font-medium text-expense-text dark:text-expense-bright border-b border-line dark:border-line-dark">{{ __('transactions.import_row') }}</th>
                                <th class="px-4 py-3 font-medium text-expense-text dark:text-expense-bright border-b border-line dark:border-line-dark">{{ __('transactions.import_errors') }}</th>
                                <th class="px-4 py-3 font-medium text-expense-text dark:text-expense-bright border-b border-line dark:border-line-dark">{{ __('transactions.import_data') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line dark:divide-line-dark">
                            @foreach ($invalid_rows as $invalid)
                                <tr>
                                    <td class="px-4 py-3 text-muted dark:text-haze border-b border-line dark:border-line-dark">
                                        Baris {{ $invalid['row'] }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-expense-text dark:text-expense-bright border-b border-line dark:border-line-dark max-w-[400px]">
                                        @foreach ($invalid['errors'] as $error)
                                            <div class="mb-1">{{ $error }}</div>
                                        @endforeach
                                    </td>
                                    <td class="px-4 py-3 text-ink dark:text-mist border-b border-line dark:border-line-dark whitespace-nowrap truncate max-w-[200px]">
                                        {{ $invalid['data']['title'] ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($invalid_count > 10)
                    <p class="mt-2 text-xs text-muted dark:text-haze">
                        {{ __('transactions.import_showing_first_errors', ['count' => 10, 'total' => $invalid_count]) }}
                    </p>
                @endif
            </div>
        @endif

        <!-- Duplicate rows preview with choice -->
        @if ($duplicate_count > 0)
            <div class="mb-6">
                <h3 class="text-base font-semibold text-ink dark:text-mist mb-3">
                    {{ __('transactions.import_duplicate_rows_title', ['count' => $duplicate_count]) }}
                </h3>
                <p class="mt-1 text-sm text-muted dark:text-haze mb-3">
                    {{ __('transactions.import_duplicate_choice_hint') }}
                </p>
                <div class="overflow-x-auto border border-line rounded-lg dark:border-line-dark">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slateblue/10 dark:bg-slateblue/20">
                            <tr>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark">{{ __('transactions.import_row') }}</th>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark">{{ __('transactions.import_date') }}</th>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark">{{ __('transactions.import_amount') }}</th>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark">{{ __('transactions.import_title') }}</th>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark">{{ __('transactions.import_account') }}</th>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark">{{ __('transactions.import_category') }}</th>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark text-center">{{ __('transactions.import_action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line dark:divide-line-dark">
                            @foreach ($duplicate_rows as $dup)
                                <?php $dupKey = 'dup_'.$dup['row']; ?>
                                <tr>
                                    <td class="px-4 py-3 text-muted dark:text-haze border-b border-line dark:border-line-dark">
                                        Baris {{ $dup['row'] }}
                                    </td>
                                    <td class="px-4 py-3 text-ink dark:text-mist border-b border-line dark:border-line-dark">{{ $dup['data']['date'] }}</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-ink dark:text-mist border-b border-line dark:border-line-dark">
                                        {{ \App\Support\Rupiah::format($dup['data']['amount']) }}
                                    </td>
                                    <td class="px-4 py-3 text-ink dark:text-mist border-b border-line dark:border-line-dark whitespace-nowrap truncate max-w-[200px]">{{ $dup['data']['title'] }}</td>
                                    <td class="px-4 py-3 text-ink dark:text-mist border-b border-line dark:border-line-dark whitespace-nowrap truncate max-w-[150px]">{{ $dup['data']['account'] }}</td>
                                    <td class="px-4 py-3 text-ink dark:text-mist border-b border-line dark:border-line-dark whitespace-nowrap truncate max-w-[150px]">{{ $dup['data']['category'] }}</td>
                                    <td class="px-4 py-3 text-center border-b border-line dark:border-line-dark">
                                        <input type="checkbox" name="duplicate_choices[{{ $dupKey }}]" value="import"
                                            {{ (($duplicate_choices[$dup['row']] ?? 'skip') === 'import') ? 'checked' : '' }}
                                            form="csv-import-confirm"
                                            class="rounded-md text-slateblue focus:ring-slateblue" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($duplicate_count > 10)
                    <p class="mt-2 text-xs text-muted dark:text-haze">
                        {{ __('transactions.import_showing_first_duplicates', ['count' => 10, 'total' => $duplicate_count]) }}
                    </p>
                @endif
            </div>
        @endif

        <!-- Confirmation form -->
        <form id="csv-import-confirm" method="POST" action="{{ route('transactions.import.confirm') }}" x-data="{ submitting: false }" x-on:submit="submitting = true">
            @csrf
            @method('POST')
            <input type="hidden" name="confirm" value="1">
            <input type="hidden" name="import_batch_token" value="{{ $importBatchToken }}">
            <input type="hidden" name="target_account_id" value="{{ $targetAccountId ?? '' }}">
            <input type="hidden" name="target_category_id" value="{{ $targetCategoryId ?? '' }}">
            @foreach ($mapping as $field => $value)
                <input type="hidden" name="mapping[{{ $field }}]" value="{{ $value }}">
            @endforeach

            <!-- Mapping summary -->
            <div class="mb-6 bg-canvas/50 dark:bg-elevated/50 rounded-lg p-4 border border-line dark:border-line-dark">
                <h4 class="text-sm font-semibold text-ink dark:text-mist mb-3">{{ __('transactions.import_mapping_summary') }}</h4>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($mapping as $field => $value)
                        @php
                            $fieldLabel = match ($field) {
                                'transaction_date' => __('transactions.field_date'),
                                'amount' => __('transactions.field_amount'),
                                'type' => __('transactions.field_type'),
                                'title' => __('transactions.field_title'),
                                'description' => __('transactions.field_description'),
                                'account' => __('transactions.field_account'),
                                'category' => __('transactions.field_category'),
                                default => $field,
                            };
                        @endphp
                        <div class="flex items-center justify-between p-2 bg-surface dark:bg-[#0E1013] rounded border border-line dark:border-line-dark">
                            <span class="text-sm text-muted dark:text-haze">{{ $fieldLabel }}</span>
                            <span class="text-sm font-medium text-ink dark:text-mist">{{ $value ?? __('transactions.import_not_mapped') }}</span>
                        </div>
                    @endforeach
                    @if ($targetAccountName)
                        <div class="flex items-center justify-between p-2 bg-surface dark:bg-[#0E1013] rounded border border-line dark:border-line-dark">
                            <span class="text-sm text-muted dark:text-haze">{{ __('transactions.import_account') }}</span>
                            <span class="text-sm font-medium text-ink dark:text-mist">{{ $targetAccountName }}</span>
                        </div>
                    @endif
                    @if ($targetCategoryName)
                        <div class="flex items-center justify-between p-2 bg-surface dark:bg-[#0E1013] rounded border border-line dark:border-line-dark">
                            <span class="text-sm text-muted dark:text-haze">{{ __('transactions.import_category') }}</span>
                            <span class="text-sm font-medium text-ink dark:text-mist">{{ $targetCategoryName }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6 border-t border-line dark:border-line-dark">
                <x-button variant="secondary" :href="route('transactions.import')">
                    {{ __('transactions.import_edit_mapping') }}
                </x-button>
                <x-primary-button type="submit" x-bind:disabled="submitting">
                    <span x-show="!submitting">{{ $valid_count > 0 ? __('transactions.import_save') : __('transactions.import_finish') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('transactions.import_processing') }}</span>
                </x-primary-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
