<div {{ $attributes->merge(['class' => 'flex gap-3 rounded-lg border border-expense/30 bg-expense-soft px-4 py-3 text-sm text-expense-ink dark:rounded-[6px] dark:border-[#542327] dark:bg-[#2A1416] dark:text-[#E85D5D]', 'role' => 'alert']) }}>
    <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
    <div>{{ $slot }}</div>
</div>
