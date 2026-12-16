<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    {{ __('categories.index_title') }}
                </h2>
            </div>

            <x-button :href="route('categories.create')">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('categories.add') }}
            </x-button>
        </div>
    </x-slot>

    @php
        $sections = [
            [
                'title' => __('categories.income_title'),
                'type' => 'income',
                'tone' => 'income',
                'categories' => $incomeCategories,
                'emptyLabel' => __('categories.empty_income'),
            ],
            [
                'title' => __('categories.expense_title'),
                'type' => 'expense',
                'tone' => 'expense',
                'categories' => $expenseCategories,
                'emptyLabel' => __('categories.empty_expense'),
            ],
        ];
    @endphp

    <div class="flex flex-col gap-6">
        @foreach ($sections as $section)
            <x-card>
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line px-5 py-4 dark:border-line-dark">
                    <div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h3 class="text-base font-semibold text-ink dark:text-mist">
                                {{ $section['title'] }}
                            </h3>
                            <x-badge :tone="$section['tone']">
                                {{ __('common.categories_count', ['count' => $section['categories']->count()]) }}
                            </x-badge>
                        </div>
                    </div>

                    <x-text-link :href="route('categories.create', ['type' => $section['type']])">
                        {{ $section['type'] === 'income' ? __('categories.add_income') : __('categories.add_expense') }}
                    </x-text-link>
                </div>

                <div class="flex flex-col divide-y divide-line lg:hidden dark:divide-line-dark">
                    @forelse ($section['categories'] as $category)
                        <div class="flex flex-col gap-3 px-4 py-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium text-ink dark:text-mist">{{ $category->name }}</p>
                                    <p class="mt-1 text-xs text-muted dark:text-haze">
                                        {{ $category->transactions_count > 0 ? __('categories.used_count', ['count' => $category->transactions_count]) : __('categories.unused_mobile') }}
                                    </p>
                                </div>
                                <x-badge :tone="$category->is_active ? 'income' : 'neutral'">
                                    {{ $category->is_active ? __('categories.active') : __('categories.inactive') }}
                                </x-badge>
                            </div>
                            <div class="flex flex-wrap items-center gap-4">
                                <a href="{{ route('categories.edit', $category) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('categories.edit') }}</a>
                                <form method="POST" action="{{ route('categories.toggle', $category) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-warning-text dark:text-[#E5A93B]">
                                        {{ $category->is_active ? __('categories.deactivate') : __('categories.activate') }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm(@js(__('categories.confirm_delete')));">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-expense-text dark:text-[#E85D5D]">{{ __('categories.delete') }}</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <x-empty-state :title="$section['emptyLabel']" :href="route('categories.create', ['type' => $section['type']])" :action="__('categories.add_action')" />
                    @endforelse
                </div>

                <div class="hidden lg:block">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs font-medium uppercase tracking-wide text-muted dark:border-b dark:border-line-dark dark:bg-[#0E1013] dark:text-[11px] dark:tracking-[0.08em] dark:text-haze">
                            <tr>
                                <th class="px-5 py-3 font-medium">{{ __('categories.name') }}</th>
                                <th class="px-5 py-3 font-medium">{{ __('categories.status') }}</th>
                                <th class="px-5 py-3 font-medium">{{ __('categories.usage') }}</th>
                                <th class="px-5 py-3 text-right font-medium">{{ __('categories.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line dark:divide-line-dark">
                            @forelse ($section['categories'] as $category)
                                <tr class="dark:hover:bg-[#171A1F] dark:transition-colors">
                                    <td class="whitespace-nowrap px-5 py-4 font-medium text-ink dark:text-mist">{{ $category->name }}</td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <x-badge :tone="$category->is_active ? 'income' : 'neutral'">
                                            {{ $category->is_active ? __('categories.active') : __('categories.inactive') }}
                                        </x-badge>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slateblue dark:text-haze">
                                        {{ $category->transactions_count > 0 ? __('categories.used_count', ['count' => $category->transactions_count]) : __('categories.unused') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <div class="flex items-center justify-end gap-4">
                                            <a href="{{ route('categories.edit', $category) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('categories.edit') }}</a>
                                            <form method="POST" action="{{ route('categories.toggle', $category) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-warning-text dark:text-warning-bright">
                                                    {{ $category->is_active ? __('categories.deactivate') : __('categories.activate') }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm(@js(__('categories.confirm_delete')));">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-expense-text dark:text-expense-bright">{{ __('categories.delete') }}</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <x-empty-state :title="$section['emptyLabel']" :href="route('categories.create', ['type' => $section['type']])" :action="__('categories.add_action')" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endforeach
    </div>
</x-app-layout>
