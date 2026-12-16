<div {{ $attributes->merge(['class' => 'flex items-center justify-center gap-3 px-6 py-12 text-sm text-muted dark:text-haze', 'role' => 'status']) }}>
    <x-icon name="loader" class="h-5 w-5 animate-spin" />
    <span>{{ $slot->isEmpty() ? __('common.loading') : $slot }}</span>
</div>
