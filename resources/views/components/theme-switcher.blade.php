<div
    class="inline-flex items-center gap-1 rounded-md border border-line bg-surface p-1 dark:rounded-[6px] dark:border-line-dark dark:bg-[#0E1013]"
    x-data="{ theme: document.documentElement.dataset.theme || 'system' }"
    @fintrack-theme-change.window="theme = $event.detail"
    role="group"
    aria-label="{{ __('common.theme') }}"
>
    <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded text-slateblue hover:bg-canvas dark:rounded-[4px] dark:text-haze dark:hover:bg-elevated" :class="theme === 'light' ? 'bg-accent-muted text-ink dark:bg-elevated dark:text-mist' : ''" @click="theme = 'light'; window.FinTrackTheme.set('light')" aria-label="{{ __('common.theme_light') }}">
        <x-icon name="sun" class="h-4 w-4" />
    </button>
    <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded text-slateblue hover:bg-canvas dark:rounded-[4px] dark:text-haze dark:hover:bg-elevated" :class="theme === 'dark' ? 'bg-accent-muted text-ink dark:bg-elevated dark:text-mist' : ''" @click="theme = 'dark'; window.FinTrackTheme.set('dark')" aria-label="{{ __('common.theme_dark') }}">
        <x-icon name="moon" class="h-4 w-4" />
    </button>
    <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded text-slateblue hover:bg-canvas dark:rounded-[4px] dark:text-haze dark:hover:bg-elevated" :class="theme === 'system' ? 'bg-accent-muted text-ink dark:bg-elevated dark:text-mist' : ''" @click="theme = 'system'; window.FinTrackTheme.set('system')" aria-label="{{ __('common.theme_system') }}">
        <x-icon name="monitor" class="h-4 w-4" />
    </button>
</div>
