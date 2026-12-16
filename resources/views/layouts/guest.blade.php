<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/fintrack-app-icon.svg') }}">

        <script>
            (function () {
                try {
                    if (sessionStorage.getItem('fintrack-splash-seen') !== '1') {
                        document.documentElement.classList.add('fintrack-splash-active');
                    }
                } catch (error) {
                    document.documentElement.classList.add('fintrack-splash-active');
                }
            })();
        </script>

        <title>FinTrack</title>

        @include('layouts.partials.theme-boot')

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|ibm-plex-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-ink antialiased dark:bg-night dark:text-mist">
        <div class="flex min-h-screen flex-col">
            <div class="flex justify-end px-4 py-4">
                <x-theme-switcher />
            </div>

            <div class="flex flex-1 flex-col items-center justify-center px-4 pb-10">
                <x-brand href="/" class="mb-6" />

                <div class="w-full max-w-md rounded-lg border border-line bg-surface p-6 shadow-card dark:rounded-[8px] dark:border-line-dark dark:bg-panel dark:shadow-none">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </body>
</html>
