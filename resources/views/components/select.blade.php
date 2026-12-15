@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'block w-full min-h-11 rounded-md border-line bg-surface px-3 text-base text-ink shadow-none focus:border-accent focus:ring-accent dark:border-line-dark dark:bg-elevated dark:text-mist dark:focus:border-accent-soft dark:focus:ring-accent-soft']) }}>
    {{ $slot }}
</select>
