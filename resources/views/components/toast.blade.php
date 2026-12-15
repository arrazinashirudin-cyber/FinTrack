@props(['tone' => 'success'])

@php
    $tones = [
        'success' => 'border-income/30 bg-income-soft text-income-ink dark:border-income/40 dark:bg-income-dark dark:text-income-bright',
        'error' => 'border-expense/30 bg-expense-soft text-expense-ink dark:border-expense/40 dark:bg-expense-dark dark:text-expense-bright',
        'warning' => 'border-warning/30 bg-warning-soft text-warning-ink dark:border-warning/40 dark:bg-warning-dark dark:text-warning-bright',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-lg border px-4 py-3 text-sm '.($tones[$tone] ?? $tones['success']), 'role' => 'status']) }}>
    {{ $slot }}
</div>
