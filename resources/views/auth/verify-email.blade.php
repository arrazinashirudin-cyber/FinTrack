<x-guest-layout>
    <div class="mb-4 text-sm text-muted dark:text-haze">
        {{ __('auth.verify_intro') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 text-sm font-medium text-income-text dark:text-income-bright">
            {{ __('auth.verification_sent') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>
                {{ __('auth.resend_verification') }}
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text underline-offset-2 hover:underline dark:text-mist dark:hover:text-white">
                {{ __('auth.logout') }}
            </button>
        </form>
    </div>
</x-guest-layout>
