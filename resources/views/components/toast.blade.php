@props(['tone' => 'success'])

@php
    $tones = [
        'success' => 'border-income/30 bg-income-soft text-income-ink dark:border-[#1E4734] dark:bg-[#10261C] dark:text-[#2ECC85]',
        'error' => 'border-expense/30 bg-expense-soft text-expense-ink dark:border-[#542327] dark:bg-[#2A1416] dark:text-[#E85D5D]',
        'warning' => 'border-warning/30 bg-warning-soft text-warning-ink dark:border-[#523E1B] dark:bg-[#292011] dark:text-[#E5A93B]',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-lg border px-4 py-3 text-sm dark:rounded-[6px] '.($tones[$tone] ?? $tones['success']), 'role' => 'status']) }}>
    {{ $slot }}
</div>
