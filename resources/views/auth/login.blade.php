<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf

        <div class="flex flex-col gap-1">
            <x-input-label for="email" :value="__('auth.email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="password" :value="__('auth.password_label')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="inline-flex min-h-11 items-center gap-2">
            <input id="remember_me" type="checkbox" class="h-5 w-5 rounded border-line text-accent shadow-none focus:ring-accent dark:rounded-[4px] dark:border-line-dark dark:bg-[#0E1013] dark:text-mist dark:focus:ring-mist/30 dark:focus:ring-offset-night" name="remember">
            <span class="text-sm text-slateblue dark:text-haze">{{ __('auth.remember_me') }}</span>
        </label>

        <div class="flex flex-wrap items-center justify-end gap-3">
            @if (Route::has('password.request'))
                <x-text-link :href="route('password.request')">
                    {{ __('auth.forgot_password') }}
                </x-text-link>
            @endif

            <x-primary-button>
                {{ __('auth.login') }}
            </x-primary-button>
        </div>

        @if (Route::has('register'))
            <p class="flex min-h-11 flex-wrap items-center justify-center gap-1 text-center text-sm text-muted dark:text-haze">
                {{ __('auth.no_account') }}
                <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center font-medium text-accent-text hover:underline dark:text-mist dark:hover:text-white">{{ __('auth.register_link') }}</a>
            </p>
        @endif
    </form>
</x-guest-layout>
