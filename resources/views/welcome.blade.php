<x-guest-layout>
    <div class="flex flex-col gap-5">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-ink dark:text-mist">Your Money, Clearly.</h1>
            <p class="mt-2 text-sm text-muted dark:text-haze">Catat pemasukan dan pengeluaran, lalu lihat kondisinya dengan tenang.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if (Route::has('login'))
                @auth
                    <x-button :href="route('dashboard')">{{ __('dashboard.nav') }}</x-button>
                @else
                    <x-button :href="route('login')">{{ __('Log in') }}</x-button>
                    @if (Route::has('register'))
                        <x-button variant="secondary" :href="route('register')">{{ __('Register') }}</x-button>
                    @endif
                @endauth
            @endif
        </div>
    </div>
</x-guest-layout>
