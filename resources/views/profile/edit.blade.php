<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="flex max-w-3xl flex-col gap-4">
        <x-card class="p-5 sm:p-6">
            @include('profile.partials.update-profile-information-form')
        </x-card>

        <x-card class="p-5 sm:p-6">
            @include('profile.partials.update-password-form')
        </x-card>

        <x-card class="p-5 sm:p-6">
            @include('profile.partials.delete-user-form')
        </x-card>
    </div>
</x-app-layout>
