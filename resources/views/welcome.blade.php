<x-guest-layout>
    @guest
        <x-launch-splash />
    @endguest

    <div class="flex flex-col gap-5">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-ink dark:text-mist">{{ __('common.welcome_tagline') }}</h1>
            <p class="mt-2 text-sm text-muted dark:text-haze">{{ __('common.welcome_description') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if (Route::has('login'))
                @auth
                    <x-button :href="route('dashboard')">{{ __('dashboard.nav') }}</x-button>
                @else
                    <x-button :href="route('login')">{{ __('common.login') }}</x-button>
                    @if (Route::has('register'))
                        <x-button variant="secondary" :href="route('register')">{{ __('common.register') }}</x-button>
                    @endif
                @endauth
            @endif
        </div>
    </div>
</x-guest-layout>
