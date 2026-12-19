<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col items-start justify-between gap-3 w-full">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ __('transactions.import_result_title') }}
                </h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">{{ $filename }}</p>
            </div>
            <x-button :href="route('transactions.index')">
                <x-icon name="chevron-left" class="h-4 w-4" />
                {{ __('transactions.back_to_transactions') }}
            </x-button>
        </div>
    </x-slot>

    <x-card class="p-5 sm:p-6">
        <!-- Result summary -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4 mb-6">
            <div class="bg-canvas/50 dark:bg-elevated/50 rounded-lg p-4 border border-line dark:border-line-dark">
                <p class="text-xs font-medium text-muted dark:text-haze uppercase tracking-wide">{{ __('transactions.import_result_total') }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-ink dark:text-mist">{{ $total_rows }}</p>
            </div>
            <div class="bg-canvas/50 dark:bg-elevated/50 rounded-lg p-4 border border-line dark:border-line-dark">
                <p class="text-xs font-medium text-income-text dark:text-income-bright uppercase tracking-wide">{{ __('transactions.import_result_imported') }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-income-text dark:text-income-bright">{{ $imported_count }}</p>
            </div>
            <div class="bg-canvas/50 dark:bg-elevated/50 rounded-lg p-4 border border-line dark:border-line-dark">
                <p class="text-xs font-medium text-muted dark:text-haze uppercase tracking-wide">{{ __('transactions.import_result_skipped') }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-slateblue dark:text-mist">{{ $duplicate_count }}</p>
            </div>
            <div class="bg-canvas/50 dark:bg-elevated/50 rounded-lg p-4 border border-line dark:border-line-dark">
                <p class="text-xs font-medium text-expense-text dark:text-expense-bright uppercase tracking-wide">{{ __('transactions.import_result_failed') }}</p>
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

        @if ($imported_count > 0)
            <div class="mb-6 bg-income-soft dark:bg-income-ink/10 border border-income-soft dark:border-income-ink rounded-lg p-4">
                <div class="flex items-start gap-3">
                    <x-icon name="check" class="h-5 w-5 text-income-text dark:text-income-bright mt-0.5" />
                    <div>
                        <h3 class="text-base font-semibold text-ink dark:text-mist">{{ __('transactions.import_success') }}</h3>
                        <p class="mt-1 text-sm text-muted dark:text-haze">
                            {{ __('transactions.import_success_message', ['count' => $imported_count, 'failed' => $invalid_count, 'duplicates' => $duplicate_count]) }}
                        </p>
                    </div>
                </div>
            </div>
        @elseif ($invalid_count > 0)
            <div class="mb-6">
                <x-error-state>{{ __('transactions.import_all_failed', ['count' => $invalid_count]) }}</x-error-state>
            </div>
        @else
            <div class="mb-6 rounded-lg border border-line bg-canvas p-4 text-sm text-ink dark:border-line-dark dark:bg-elevated dark:text-mist">
                {{ __('transactions.import_all_duplicates') }}
            </div>
        @endif

        <!-- Invalid rows detail -->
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
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line dark:divide-line-dark">
                            @foreach ($invalid_rows as $invalid)
                                <tr>
                                    <td class="px-4 py-3 text-muted dark:text-haze border-b border-line dark:border-line-dark">
                                        Baris {{ $invalid['row'] }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-expense-text dark:text-expense-bright border-b border-line dark:border-line-dark max-w-[500px]">
                                        @foreach ($invalid['errors'] as $error)
                                            <div class="mb-1">{{ $error }}</div>
                                        @endforeach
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

        <!-- Duplicate rows detail -->
        @if ($duplicate_count > 0)
            <div class="mb-6">
                <h3 class="text-base font-semibold text-ink dark:text-mist mb-3">
                    {{ __('transactions.import_duplicate_rows_title', ['count' => $duplicate_count]) }}
                </h3>
                <p class="mt-1 text-sm text-muted dark:text-haze mb-3">
                    {{ __('transactions.import_duplicate_skipped') }}
                </p>
                <div class="overflow-x-auto border border-line rounded-lg dark:border-line-dark">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slateblue/10 dark:bg-slateblue/20">
                            <tr>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark">{{ __('transactions.import_row') }}</th>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark">{{ __('transactions.import_date') }}</th>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark">{{ __('transactions.import_amount') }}</th>
                                <th class="px-4 py-3 font-medium text-slateblue dark:text-mist border-b border-line dark:border-line-dark">{{ __('transactions.import_title') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line dark:divide-line-dark">
                            @foreach ($duplicate_rows as $dup)
                                <tr>
                                    <td class="px-4 py-3 text-muted dark:text-haze border-b border-line dark:border-line-dark">
                                        Baris {{ $dup['row'] }}
                                    </td>
                                    <td class="px-4 py-3 text-ink dark:text-mist border-b border-line dark:border-line-dark">{{ $dup['data']['date'] }}</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-ink dark:text-mist border-b border-line dark:border-line-dark">
                                        {{ \App\Support\Rupiah::format($dup['data']['amount']) }}
                                    </td>
                                    <td class="px-4 py-3 text-ink dark:text-mist border-b border-line dark:border-line-dark whitespace-nowrap truncate max-w-[200px]">{{ $dup['data']['title'] }}</td>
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

        <div class="pt-6 border-t border-line dark:border-line-dark">
            <x-button :href="route('transactions.index')" class="w-full sm:w-auto">
                {{ __('transactions.view_transactions') }}
            </x-button>
        </div>
    </x-card>
</x-app-layout>
