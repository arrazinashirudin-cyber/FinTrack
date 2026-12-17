<section class="space-y-6">
    <header>
        <h2 class="text-lg font-semibold text-ink dark:text-mist">
            {{ __('profile.delete_title') }}
        </h2>

        <p class="mt-1 text-sm text-muted dark:text-haze">
            {{ __('profile.delete_description') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('profile.delete_button') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-semibold text-ink dark:text-mist">
                {{ __('profile.delete_confirm_title') }}
            </h2>

            <p class="mt-1 text-sm text-muted dark:text-haze">
                {{ __('profile.delete_confirm_description') }}
            </p>

            @if ($user->google_id)
                <p class="mt-3 text-sm text-muted dark:text-haze">
                    {{ __('profile.google_password_hint') }}
                </p>
            @endif

            <div class="mt-6">
                <x-input-label for="password" :value="__('auth.password_label')" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    required
                    :placeholder="__('auth.password_label')"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('profile.cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    {{ __('profile.delete_button') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
