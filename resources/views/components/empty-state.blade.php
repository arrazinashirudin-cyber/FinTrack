@props(['title', 'href' => null, 'action' => null, 'variant' => 'default', 'chartType' => null])

@if ($variant === 'chart')
    <div {{ $attributes->merge(['class' => 'px-5 py-5']) }}>
        <div class="flex flex-col gap-4" role="img" aria-label="{{ $title }}">
            <!-- Chart structure with grid lines -->
            <div class="relative h-32 overflow-hidden rounded-lg bg-canvas/50 dark:bg-elevated/50">
                <!-- Grid lines -->
                @for ($i = 0; $i < 4; $i++)
                    <div class="absolute left-0 right-0 border-t border-line/30 dark:border-line-dark/30" style="top: {{ 25 * $i }}%"></div>
                @endfor
                <!-- Baseline -->
                <div class="absolute left-0 right-0 bottom-0 border-b border-line/50 dark:border-line-dark/50"></div>
                <!-- Empty message -->
                <div class="absolute inset-0 flex items-center justify-center">
                    <div class="text-center px-4">
                        <x-icon name="inbox" class="mx-auto h-10 w-10 text-silver/50 dark:text-[#555C68]/50" />
                        <p class="mt-3 font-medium text-ink dark:text-mist">{{ $title }}</p>
                        @if ($slot->isNotEmpty())
                            <div class="mt-1 text-sm text-muted dark:text-haze">{{ $slot }}</div>
                        @endif
                        @if ($href && $action)
                            <x-button variant="ghost" :href="$href" class="mt-4">{{ $action }}</x-button>
                        @endif
                    </div>
                </div>
            </div>
            <!-- Legend placeholder -->
            <div class="flex justify-center gap-6 text-xs font-medium text-muted dark:text-haze">
                @if ($chartType === 'income')
                    <span class="inline-flex items-center gap-1.5 text-income-text dark:text-income-bright"><span class="h-2 w-2 rounded-full bg-income"></span>{{ __('analytics.income') }}</span>
                @elseif ($chartType === 'expense')
                    <span class="inline-flex items-center gap-1.5 text-expense-text dark:text-expense-bright"><span class="h-2 w-2 rounded-full bg-expense"></span>{{ __('analytics.expense') }}</span>
                @else
                    <span class="inline-flex items-center gap-1.5 text-income-text dark:text-income-bright"><span class="h-2 w-2 rounded-full bg-income"></span>{{ __('analytics.income') }}</span>
                    <span class="inline-flex items-center gap-1.5 text-expense-text dark:text-expense-bright"><span class="h-2 w-2 rounded-full bg-expense"></span>{{ __('analytics.expense') }}</span>
                @endif
            </div>
        </div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'px-6 py-12 text-center']) }}>
        <x-icon name="inbox" class="mx-auto h-8 w-8 text-silver dark:text-[#555C68]" />
        <p class="mt-3 font-medium text-ink dark:text-mist">{{ $title }}</p>
        @if ($slot->isNotEmpty())
            <div class="mt-1 text-sm text-muted dark:text-haze">{{ $slot }}</div>
        @endif
        @if ($href && $action)
            <x-button variant="ghost" :href="$href" class="mt-4">{{ $action }}</x-button>
        @endif
    </div>
@endif