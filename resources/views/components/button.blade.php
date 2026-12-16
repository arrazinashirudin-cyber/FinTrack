@props(['variant' => 'primary', 'href' => null])

@php
    $variants = [
        'primary' => 'bg-ink text-white hover:bg-slateblue dark:bg-mist dark:text-night dark:hover:bg-white',
        'secondary' => 'border border-line bg-surface text-ink hover:bg-canvas dark:border-line-dark dark:bg-elevated dark:text-mist dark:hover:border-[#343A46] dark:hover:bg-[#22262D]',
        'danger' => 'bg-expense-text text-white hover:bg-expense-ink dark:border dark:border-[#5C262B] dark:bg-[#2A1416] dark:text-[#E85D5D] dark:hover:bg-[#3A1A1D]',
        'ghost' => 'text-accent-text hover:bg-accent-muted dark:text-mist dark:hover:bg-elevated',
    ];

    $classes = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-md px-4 text-sm font-medium transition duration-150 focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-canvas disabled:cursor-not-allowed disabled:opacity-50 dark:rounded-[6px] dark:focus:ring-mist/30 dark:focus:ring-offset-night '.($variants[$variant] ?? $variants['primary']);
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
