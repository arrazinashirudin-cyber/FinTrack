@props(['tone' => 'neutral'])

@php
    $tones = [
        'neutral' => 'bg-canvas text-slateblue dark:border-[#2C313A] dark:bg-elevated dark:text-haze',
        'income' => 'bg-income-soft text-income-ink dark:border-[#1E4734] dark:bg-[#10261C] dark:text-[#2ECC85]',
        'expense' => 'bg-expense-soft text-expense-ink dark:border-[#542327] dark:bg-[#2A1416] dark:text-[#E85D5D]',
        'warning' => 'bg-warning-soft text-warning-ink dark:border-[#523E1B] dark:bg-[#292011] dark:text-[#E5A93B]',
        'info' => 'bg-accent-muted text-accent-ink dark:border-[#2C313A] dark:bg-elevated dark:text-mist',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium dark:rounded-[4px] dark:border dark:px-2 dark:text-[11px] dark:tracking-wide '.($tones[$tone] ?? $tones['neutral'])]) }}>
    {{ $slot }}
</span>
