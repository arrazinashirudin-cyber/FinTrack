@props(['variant' => 'primary', 'href' => null])

@php
    $variants = [
        'primary' => 'bg-ink text-white hover:bg-slateblue dark:bg-accent-soft dark:text-ink dark:hover:bg-accent',
        'secondary' => 'border border-line bg-surface text-ink hover:bg-canvas dark:border-line-dark dark:bg-elevated dark:text-mist dark:hover:bg-panel',
        'danger' => 'bg-expense-text text-white hover:bg-expense-ink',
        'ghost' => 'text-accent-text hover:bg-accent-muted dark:text-accent-soft dark:hover:bg-elevated',
    ];

    $classes = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-md px-4 text-sm font-medium transition duration-150 focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-canvas disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-accent-soft dark:focus:ring-offset-night '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
