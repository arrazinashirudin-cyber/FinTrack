@props(['href' => '/', 'compact' => false])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'flex min-h-11 min-w-0 items-center gap-2']) }}>
    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-ink text-sm font-semibold text-white dark:bg-accent-soft dark:text-ink">F</span>
    <span class="min-w-0">
        <span class="block text-base font-semibold leading-tight text-ink dark:text-mist">FinTrack</span>
        @unless ($compact)
            <span class="block text-[11px] leading-tight text-muted dark:text-haze">Your Money, Clearly.</span>
        @endunless
    </span>
</a>
