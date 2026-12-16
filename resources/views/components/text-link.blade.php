<a {{ $attributes->merge(['class' => 'inline-flex min-h-11 items-center text-sm font-medium text-accent-text underline-offset-2 hover:underline focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-canvas dark:text-mist dark:hover:text-white dark:focus:ring-mist/30 dark:focus:ring-offset-night']) }}>
    {{ $slot }}
</a>
