@php
    $barClass = match ($usage['status']) {
        'over' => 'bg-expense dark:bg-[#E85D5D]',
        'near' => 'bg-warning dark:bg-[#E5A93B]',
        default => 'bg-accent dark:bg-[#2ECC85]',
    };
    $badgeTone = match ($usage['status']) {
        'over' => 'expense',
        'near' => 'warning',
        default => 'income',
    };
@endphp

<div class="flex flex-col gap-2">
    <div class="flex items-center justify-between gap-3 text-sm">
        <span class="font-medium text-ink dark:text-mist">{{ $usage['percent'] }}%</span>
        <x-badge :tone="$badgeTone">{{ __('budgets.statuses.'.$usage['status']) }}</x-badge>
    </div>
    <div
        class="h-2 overflow-hidden rounded-full bg-canvas dark:h-1.5 dark:rounded-[2px] dark:bg-elevated"
        role="img"
        title="{{ __('budgets.spent') }} {{ \App\Support\Rupiah::format($usage['spent']) }} / {{ \App\Support\Rupiah::format($budget->amount) }}"
        aria-label="{{ __('budgets.progress') }} {{ $usage['percent'] }}%"
    >
        <div class="h-full rounded-full dark:rounded-[2px] {{ $barClass }}" style="width: {{ $usage['bar'] }}%"></div>
    </div>
    @if ($usage['warning'])
        <p @class([
            'text-xs font-medium',
            'text-expense-text dark:text-expense-bright' => $usage['warning'] === '100',
            'text-warning-ink dark:text-warning-bright' => $usage['warning'] !== '100',
        ])>{{ __('budgets.warnings.'.$usage['warning']) }}</p>
    @endif
</div>
