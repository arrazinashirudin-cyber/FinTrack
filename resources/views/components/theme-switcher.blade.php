<div data-theme-switcher class="relative grid w-36 grid-cols-3 rounded-md border border-line bg-surface p-1 dark:rounded-[6px] dark:border-line-dark dark:bg-[#0E1013]" aria-label="{{ __('common.theme') }}">
    <span data-theme-thumb role="slider" tabindex="0" aria-label="{{ __('common.theme') }}" aria-valuemin="0" aria-valuemax="2" class="theme-switcher-thumb absolute inset-y-1 left-1 z-0 w-[calc((100%-0.5rem)/3)] rounded bg-canvas shadow-card dark:bg-elevated dark:shadow-none"></span>
    <button type="button" data-theme-choice="light" class="relative z-10 inline-flex h-10 items-center justify-center rounded text-slateblue hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink dark:text-haze dark:hover:text-mist dark:focus-visible:outline-mist" aria-label="{{ __('common.theme_light') }}" aria-pressed="false">
        <x-icon name="sun" class="h-4 w-4" />
    </button>
    <button type="button" data-theme-choice="dark" class="relative z-10 inline-flex h-10 items-center justify-center rounded text-slateblue hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink dark:text-haze dark:hover:text-mist dark:focus-visible:outline-mist" aria-label="{{ __('common.theme_dark') }}" aria-pressed="false">
        <x-icon name="moon" class="h-4 w-4" />
    </button>
    <button type="button" data-theme-choice="system" class="relative z-10 inline-flex h-10 items-center justify-center rounded text-slateblue hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink dark:text-haze dark:hover:text-mist dark:focus-visible:outline-mist" aria-label="{{ __('common.theme_system') }}" aria-pressed="false">
        <x-icon name="monitor" class="h-4 w-4" />
    </button>
</div>
