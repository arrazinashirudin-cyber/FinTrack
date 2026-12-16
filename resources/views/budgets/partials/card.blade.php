<article class="flex flex-col gap-3 rounded-md border border-line p-4 dark:rounded-[6px] dark:border-line-dark dark:bg-[#0E1013]">
    <div class="flex items-start justify-between gap-3">
        <a href="{{ route('budgets.show', $row['budget']) }}" class="font-medium text-ink hover:text-accent-text dark:text-mist dark:hover:text-white">
            {{ $row['budget']->category->name }}
        </a>
        <span class="text-sm font-semibold tabular-nums text-ink dark:text-mist">
            <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['usage']['remaining']) }}</span>
            <span x-show="hidden" x-cloak>••••</span>
        </span>
    </div>
    <div class="grid grid-cols-2 gap-3 text-sm">
        <div>
            <p class="text-xs text-muted dark:text-haze">{{ __('budgets.amount') }}</p>
            <p class="tabular-nums text-ink dark:text-mist">
                <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['budget']->amount) }}</span>
                <span x-show="hidden" x-cloak>••••</span>
            </p>
        </div>
        <div>
            <p class="text-xs text-muted dark:text-haze">{{ __('budgets.spent') }}</p>
            <p class="tabular-nums text-expense-text dark:text-expense-bright">
                <span x-show="!hidden">{{ \App\Support\Rupiah::format($row['usage']['spent']) }}</span>
                <span x-show="hidden" x-cloak>••••</span>
            </p>
        </div>
    </div>
    @include('budgets.partials.usage', ['budget' => $row['budget'], 'usage' => $row['usage']])
    <div class="flex flex-wrap gap-2">
        <x-button variant="secondary" :href="route('budgets.edit', $row['budget'])">{{ __('budgets.edit') }}</x-button>
        <form method="POST" action="{{ route('budgets.destroy', $row['budget']) }}" onsubmit="return confirm(@js(__('budgets.confirm_delete')));">
            @csrf
            @method('DELETE')
            <x-danger-button>{{ __('budgets.delete') }}</x-danger-button>
        </form>
    </div>
</article>
