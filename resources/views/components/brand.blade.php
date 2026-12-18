@props(['href' => '/', 'compact' => false, 'markOnly' => false])

<a href="{{ $href }}" aria-label="FinTrack" {{ $attributes->merge(['class' => 'flex min-h-11 min-w-0 items-center gap-2']) }}>
    <img src="{{ asset('images/fintrack-mark.svg') }}" alt="" class="h-8 w-8 shrink-0 dark:hidden">
    <img src="{{ asset('images/fintrack-mark-light.svg') }}" alt="" class="hidden h-8 w-8 shrink-0 dark:block">
    @unless ($markOnly)
        <span class="min-w-0" data-brand-text>
            <span class="block text-base font-semibold leading-tight text-ink dark:text-mist">FinTrack</span>
            @unless ($compact)
                <span class="block text-[11px] leading-tight text-muted dark:text-haze">Your Money, Clearly.</span>
            @endunless
        </span>
    @endunless
</a>