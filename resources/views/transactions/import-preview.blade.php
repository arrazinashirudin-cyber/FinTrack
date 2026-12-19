<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col items-start justify-between gap-3 w-full">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ __('transactions.import_title') }}
                </h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">
                    {{ __('transactions.import_subtitle') }}
                </p>
            </div>
            <x-button :href="route('transactions.index')">
                <x-icon name="chevron-left" class="h-4 w-4" />
                {{ __('transactions.back') }}
            </x-button>
        </div>
    </x-slot>

    <x-card class="p-5 sm:p-6">
        @if ($errors->any())
            <div class="mb-5">
                <x-error-state>
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-error-state>
            </div>
        @endif

        <!-- File info -->
        <div class="mb-6 bg-canvas/50 dark:bg-elevated/50 rounded-lg p-4 border border-line dark:border-line-dark">
            <div class="flex items-center gap-4 mb-3">
                <x-icon name="file" class="h-5 w-5 text-slateblue dark:text-mist" />
                <div>
                    <p class="font-medium text-ink dark:text-mist">{{ $filename }}</p>
                    <p class="text-xs text-muted dark:text-haze">
                        {{ __('transactions.import_file_info', [
                            'rows' => $total_rows,
                            'delimiter' => strtoupper($delimiter ?? ',')
                        ]) }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Preview table -->
        <div class="mb-6">
            <h3 class="text-base font-semibold text-ink dark:text-mist mb-3">
                {{ __('transactions.import_preview') }}
            </h3>
            <div class="overflow-x-auto border border-line rounded-lg dark:border-line-dark">
                <table class="w-full text-left text-sm">
                    <thead class="bg-canvas/50 dark:bg-elevated/50">
                        <tr>
                            @foreach ($headers as $header)
                                <th class="px-4 py-3 font-medium text-muted dark:text-haze border-b border-line dark:border-line-dark">
                                    {{ $header }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line dark:divide-line-dark">
                        @foreach ($rows as $rowIndex => $row)
                            <tr class="hover:bg-accent-muted/50 dark:hover:bg-elevated/50 transition-colors">
                                @foreach ($row as $cell)
                                    <td class="px-4 py-3 text-ink dark:text-mist border-b border-line dark:border-line-dark whitespace-nowrap truncate max-w-[300px]">
                                        {{ $cell }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($total_rows > 10)
                <p class="mt-2 text-xs text-muted dark:text-haze">
                    {{ __('transactions.import_showing_first', ['count' => 10, 'total' => $total_rows]) }}
                </p>
            @endif
        </div>

        <!-- Column mapping form -->
        <form method="POST" action="{{ route('transactions.import.confirm') }}">
            @csrf
            @method('POST')
            <input type="hidden" name="confirm" value="0">
            <input type="hidden" name="import_batch_token" value="{{ $batchToken }}">

            <h3 class="text-base font-semibold text-ink dark:text-mist mb-4">
                {{ __('transactions.import_mapping') }}
            </h3>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
                @foreach ($mappingFields as $field => $label)
                    <div class="flex flex-col gap-2">
                        <label class="text-sm font-medium text-ink dark:text-mist">
                            {{ match ($field) {
                                'account' => __('transactions.import_account_column'),
                                'category' => __('transactions.import_category_column'),
                                default => $label,
                            } }}
                        </label>
                        <select
                            name="mapping[{{ $field }}]"
                            class="min-h-11 w-full rounded-md border border-line bg-surface px-3 text-sm text-ink dark:border-line-dark dark:bg-[#0E1013] dark:text-mist focus:border-accent focus:ring-accent"
                        >
                            <option value="">{{ __('transactions.import_skip') }}</option>
                            @foreach ($headers as $index => $header)
                                <option value="{{ $index }}" {{ ($mapping[$field] ?? null) == (string) $index ? 'selected' : '' }}>
                                    {{ $header }}
                                </option>
                            @endforeach
                        </select>
                        @if (isset($mapping[$field]) && $mapping[$field] !== null)
                            <p class="text-xs text-muted dark:text-haze">
                                {{ __('transactions.import_mapped_to', ['column' => $headers[(int) $mapping[$field]] ?? '']) }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Account mapping -->
            <div class="mb-6">
                <h4 class="text-sm font-semibold text-ink dark:text-mist mb-3">
                    {{ __('transactions.import_account') }}
                </h4>
                <select name="target_account_id" class="min-h-11 w-full rounded-md border border-line bg-surface px-3 text-sm text-ink dark:border-line-dark dark:bg-[#0E1013] dark:text-mist focus:border-accent focus:ring-accent">
                    <option value="">{{ __('transactions.import_select_account') }}</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((string) old('target_account_id', $targetAccountId ?? '') === (string) $account->id)>
                            {{ $account->name }} ({{ $account->type }})
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted dark:text-haze">
                    {{ __('transactions.import_account_hint') }}
                </p>
            </div>

            <!-- Category mapping -->
            <div class="mb-6">
                <h4 class="text-sm font-semibold text-ink dark:text-mist mb-3">
                    {{ __('transactions.import_category') }}
                </h4>
                <select name="target_category_id" class="min-h-11 w-full rounded-md border border-line bg-surface px-3 text-sm text-ink dark:border-line-dark dark:bg-[#0E1013] dark:text-mist focus:border-accent focus:ring-accent">
                    <option value="">{{ __('transactions.import_select_category') }}</option>
                    @foreach ($categoryByType as $type => $categories)
                        <optgroup label="{{ $type === 'income' ? __('transactions.income') : __('transactions.expense') }}">
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('target_category_id', $targetCategoryId ?? '') === (string) $category->id)>
                                    {{ $category->name }} ({{ $type === 'income' ? __('transactions.income') : __('transactions.expense') }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted dark:text-haze">
                    {{ __('transactions.import_category_hint') }}
                </p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6 border-t border-line dark:border-line-dark">
                <x-button variant="secondary" :href="route('transactions.index')">
                    {{ __('transactions.cancel') }}
                </x-button>
                <x-primary-button type="submit">
                    {{ __('transactions.import_continue') }}
                </x-primary-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
