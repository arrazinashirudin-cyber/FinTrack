@props(['title', 'href' => null, 'action' => null])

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
