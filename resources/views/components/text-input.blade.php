@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block w-full min-h-11 rounded-md border-line bg-surface px-3 text-base text-ink shadow-none placeholder:text-silver focus:border-accent focus:ring-accent dark:rounded-[6px] dark:border-line-dark dark:bg-[#0E1013] dark:text-mist dark:placeholder:text-[#555C68] dark:focus:border-[#6C7484] dark:focus:ring-[#6C7484]/25']) }}>
