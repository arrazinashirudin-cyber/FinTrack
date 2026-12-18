@php
    $name = trim(Auth::user()->name);
    $words = preg_split('/\s+/u', $name) ?: [];
    $initials = '';

    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
@endphp

<header class="sticky top-0 z-20 flex items-center justify-between gap-2 border-b border-line bg-canvas px-4 py-2 dark:border-line-dark dark:bg-[#0D0F12] md:hidden">
    <div class="flex items-center gap-2 min-w-0">
        <button
            type="button"
            @click="$dispatch('open-drawer')"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-md text-slateblue hover:bg-surface dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist transition-colors"
            aria-label="{{ __('common.open_drawer') }}"
            aria-expanded="false"
            aria-controls="mobile-drawer"
        >
            <x-icon name="menu" class="h-6 w-6" />
        </button>
        <x-brand :href="route('dashboard')" mark-only class="min-w-0" />
    </div>

    <div class="flex shrink-0 items-center gap-2">
        <x-theme-switcher />

        <x-dropdown align="right" width="48">
            <x-slot name="trigger">
                <button type="button" class="flex h-11 w-11 items-center justify-center rounded-full border border-line bg-accent-muted text-xs font-semibold text-ink dark:border-[#2C313A] dark:bg-elevated dark:text-mist" aria-label="{{ __('common.account_menu') }}">
                    {{ $initials }}
                </button>
            </x-slot>

            <x-slot name="content">
                <div class="px-4 py-2">
                    <p class="truncate text-sm font-medium text-ink dark:text-mist">{{ Auth::user()->name }}</p>
                    <p class="truncate text-xs text-muted dark:text-haze">{{ Auth::user()->email }}</p>
                </div>
                <x-dropdown-link :href="route('profile.edit')">
                    {{ __('profile.nav') }}
                </x-dropdown-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('auth.logout') }}
                    </x-dropdown-link>
                </form>
            </x-slot>
        </x-dropdown>
    </div>
</header>