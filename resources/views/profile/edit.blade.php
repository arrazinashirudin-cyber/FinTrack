<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
            {{ __('profile.title') }}
        </h2>
    </x-slot>

    <div class="flex max-w-3xl flex-col gap-4">
        <x-card class="p-5 sm:p-6 dark:border-0 dark:bg-transparent dark:p-0 dark:space-y-6">
            <x-card class="p-5 sm:p-6">
                <!-- Photo Upload Card -->
                @php
                    $photoPath = $user->photo ? asset('uploads/profile/' . basename($user->photo)) : null;
                    $initials = Str::upper(preg_replace('/\s+/', '', substr($user->name, 0, 1)));
                @endphp

                @if($user->photo)
                    <div class="text-center">
                        <img src="{{ $photoPath }}" alt="{{ $user->name }} profile photo" class="rounded-full w-32 h-32 object-cover mx-auto my-2 border-2 border-canvas dark:border-line-dark">
                        <p class="text-sm text-muted dark:text-haze mt-1">{{ __('profile.current_photo') }}</p>
                    </div>
                @else
                    <div class="text-center">
                        <div class="rounded-full w-32 h-32 bg-canvas dark:bg-elevated dark:border dark:border-[#2C313A] flex items-center justify-center mx-auto my-2 text-2xl font-medium text-silver dark:text-mist">
                            {{ $initials }}
                        </div>
                        <p class="text-sm text-muted dark:text-haze mt-1">{{ __('profile.no_photo') }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.uploadPhoto') }}" enctype="multipart/form-data" class="mt-4">
                    @csrf

                    <div class="flex items-center gap-3">
                        <input type="file" name="photo" accept="image/*" class="hidden" id="photoInput">
                        <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-medium text-accent-text hover:bg-accent-muted dark:rounded-[6px] dark:border dark:border-line-dark dark:bg-elevated dark:text-mist dark:hover:bg-[#22262D]" onclick="document.getElementById('photoInput').click()">
                            <x-icon name="camera" class="h-4 w-4" /> {{ __('profile.upload_photo') }}
                        </button>
                    </div>

                    @if($errors->has('photo'))
                        <p class="mt-2 text-sm text-expense-text dark:text-[#E85D5D]">{{ $errors->first('photo') }}</p>
                    @endif

                    <button type="submit" class="mt-2 inline-flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-medium text-accent-text hover:bg-accent-muted dark:rounded-[6px] dark:bg-mist dark:text-night dark:hover:bg-white">
                        <x-icon name="upload" class="h-4 w-4" /> {{ __('profile.upload') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('profile.deletePhoto') }}" class="mt-3">
                    @csrf
                    @method('POST')
                    <button type="submit" class="mt-2 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md px-3 text-sm font-medium text-warning-text dark:rounded-[6px] dark:text-[#E5A93B] dark:hover:bg-elevated" onclick="return confirm(@js(__('profile.confirm_delete_photo')))">
                        <x-icon name="trash" class="h-4 w-4" /> {{ __('profile.delete_photo') }}
                    </button>
                </form>
            </x-card>

            <x-card class="p-5 sm:p-6">
                <section class="mb-6">
                    <h2 class="text-lg font-semibold text-ink dark:text-mist">{{ __('profile.google_title') }}</h2>
                    <p class="mt-1 text-sm text-muted dark:text-haze">{{ $user->google_id ? __('profile.google_connected') : __('profile.google_not_connected') }}</p>
                    @if (! $user->google_id)
                        <a href="{{ route('auth.google') }}" class="mt-3 inline-flex min-h-11 items-center justify-center gap-2 rounded-md border border-line px-4 py-2 text-sm font-medium text-ink transition hover:bg-canvas dark:rounded-[6px] dark:border-line-dark dark:text-mist dark:hover:bg-elevated">
                            {{ __('profile.google_connect_action') }}
                        </a>
                    @endif
                    @if (session('google_link_error'))
                        <p class="mt-2 text-sm text-expense-text dark:text-[#E85D5D]">{{ __('auth.google_error') }}</p>
                    @endif
                    @if (session('google_linked'))
                        <p class="mt-2 text-sm text-income-text dark:text-income-bright">{{ __('profile.google_link_success') }}</p>
                    @endif
                </section>

                <section>
                    <header>
                        <h2 class="text-lg font-semibold text-ink dark:text-mist">
                            {{ __('profile.language_title') }}
                        </h2>
                        <p class="mt-1 text-sm text-muted dark:text-haze">
                            {{ __('profile.language_description') }}
                        </p>
                    </header>

                    <form method="POST" action="{{ route('locale.update') }}" class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-end">
                        @csrf
                        @method('PATCH')

                        <div class="flex flex-1 flex-col gap-1">
                            <x-input-label for="locale" :value="__('profile.language_label')" />
                            <x-select id="locale" name="locale">
                                <option value="id" @selected(app()->getLocale() === 'id')>{{ __('profile.language_id') }}</option>
                                <option value="en" @selected(app()->getLocale() === 'en')>{{ __('profile.language_en') }}</option>
                            </x-select>
                            <x-input-error :messages="$errors->get('locale')" />
                        </div>

                        <div class="flex items-center gap-3">
                            <x-primary-button>{{ __('profile.save') }}</x-primary-button>
                            @if (session('status') === 'locale-updated')
                                <p
                                    x-data="{ show: true }"
                                    x-show="show"
                                    x-transition
                                    x-init="setTimeout(() => show = false, 2500)"
                                    class="text-sm text-muted dark:text-haze"
                                >{{ __('profile.language_saved') }}</p>
                            @endif
                        </div>
                    </form>
                </section>
            </x-card>

            @include('profile.partials.update-profile-information-form')

            <x-card class="p-5 sm:p-6">
                @include('profile.partials.update-password-form')
            </x-card>

            <x-card class="p-5 sm:p-6">
                @include('profile.partials.delete-user-form')
            </x-card>
        </x-card>
    </div>
</x-app-layout>
