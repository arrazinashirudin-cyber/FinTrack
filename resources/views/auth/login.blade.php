<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf

        <div class="flex flex-col gap-1">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="flex flex-col gap-1">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="inline-flex min-h-11 items-center gap-2">
            <input id="remember_me" type="checkbox" class="h-5 w-5 rounded border-line text-accent shadow-none focus:ring-accent dark:border-line-dark dark:bg-elevated dark:focus:ring-offset-night" name="remember">
            <span class="text-sm text-slateblue dark:text-haze">{{ __('Remember me') }}</span>
        </label>

        <div class="flex flex-wrap items-center justify-end gap-3">
            @if (Route::has('password.request'))
                <x-text-link :href="route('password.request')">
                    {{ __('Forgot your password?') }}
                </x-text-link>
            @endif

            <x-primary-button>
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
