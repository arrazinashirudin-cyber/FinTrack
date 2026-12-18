<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/fintrack-app-icon.svg') }}">

        <title>FinTrack</title>

        @include('layouts.partials.theme-boot')

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|ibm-plex-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-ink antialiased dark:bg-night dark:text-mist" x-data="{ drawerOpen: false }" @keydown.escape.window="drawerOpen = false">
        <div class="min-h-screen md:grid md:grid-cols-[var(--sidebar-width,15rem)_minmax(0,1fr)]">
            @include('layouts.navigation')

            <div class="flex min-w-0 flex-col pb-24 md:pb-0">
                @include('layouts.partials.mobile-header')

                <main class="mx-auto w-full min-w-0 max-w-5xl flex-1 px-4 py-6 md:px-8 md:py-8">
                    @isset($header)
                        <div class="mb-6">
                            {{ $header }}
                        </div>
                    @endisset

                    @if (session('success'))
                        <div class="mb-6">
                            <x-toast>{{ session('success') }}</x-toast>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-6">
                            <x-error-state>{{ session('error') }}</x-error-state>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        @include('layouts.partials.mobile-drawer')

        @include('layouts.partials.bottom-nav')
    </body>
</html>