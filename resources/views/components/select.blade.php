@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'block w-full min-h-11 rounded-md border-line bg-surface px-3 text-base text-ink shadow-none focus:border-accent focus:ring-accent dark:rounded-[6px] dark:border-line-dark dark:bg-[#0E1013] dark:text-mist dark:focus:border-[#6C7484] dark:focus:ring-[#6C7484]/25']) }}>
    {{ $slot }}
</select>
