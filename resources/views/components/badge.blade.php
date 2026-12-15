@props(['tone' => 'neutral'])

@php
    $tones = [
        'neutral' => 'bg-canvas text-slateblue dark:bg-elevated dark:text-haze',
        'income' => 'bg-income-soft text-income-ink dark:bg-income-dark dark:text-income-bright',
        'expense' => 'bg-expense-soft text-expense-ink dark:bg-expense-dark dark:text-expense-bright',
        'warning' => 'bg-warning-soft text-warning-ink dark:bg-warning-dark dark:text-warning-bright',
        'info' => 'bg-accent-muted text-accent-ink dark:bg-elevated dark:text-accent-soft',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.($tones[$tone] ?? $tones['neutral'])]) }}>
    {{ $slot }}
</span>
