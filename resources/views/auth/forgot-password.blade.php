<x-guest-layout>
    <div class="mb-4 text-sm text-muted dark:text-haze">
        {{ __('auth.forgot_intro') }}
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf

        <div class="flex flex-col gap-1">
            <x-input-label for="email" :value="__('auth.email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="flex items-center justify-end">
            <x-primary-button>
                {{ __('auth.email_reset_link') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
