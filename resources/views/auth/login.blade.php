<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />
    <x-auth-session-status class="mb-4" :status="session('google_error') ? __('auth.google_error') : null" />

    <a href="{{ route('auth.google') }}" class="flex min-h-11 w-full items-center justify-center gap-3 rounded-md border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:rounded-[6px] dark:border-line-dark dark:bg-panel dark:text-mist dark:hover:bg-elevated">
        <svg aria-hidden="true" viewBox="0 0 48 48" class="h-5 w-5"><path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11a9.4 9.4 0 0 1-4.1 6.2v5.1h6.6c3.9-3.6 6.1-8.9 6.1-15Z"/><path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.8l-6.6-5.1c-1.8 1.2-4.1 1.9-6.9 1.9-5.3 0-9.8-3.6-11.4-8.4H5.8v5.3A20 20 0 0 0 24 44Z"/><path fill="#FBBC05" d="M12.6 27.6a12 12 0 0 1 0-7.2v-5.3H5.8a20 20 0 0 0 0 17.8l6.8-5.3Z"/><path fill="#EA4335" d="M24 12c3 0 5.7 1 7.8 3.1l5.8-5.8A19.4 19.4 0 0 0 24 4 20 20 0 0 0 5.8 15.1l6.8 5.3C14.2 15.6 18.7 12 24 12Z"/></svg>
        {{ __('auth.google_continue') }}
    </a>
    <div class="my-1 flex items-center gap-3 text-xs font-medium text-muted dark:text-haze"><span class="h-px flex-1 bg-line dark:bg-line-dark"></span><span>{{ __('auth.or') }}</span><span class="h-px flex-1 bg-line dark:bg-line-dark"></span></div>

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
