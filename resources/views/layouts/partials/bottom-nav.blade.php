@php
    $navItems = [
        ['href' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'label' => __('dashboard.nav'), 'icon' => 'dashboard'],
        ['href' => route('accounts.index'), 'active' => request()->routeIs('accounts.*'), 'label' => __('accounts.nav'), 'icon' => 'wallet'],
        ['href' => route('transactions.index'), 'active' => request()->routeIs('transactions.*'), 'label' => __('transactions.nav'), 'icon' => 'activity'],
        ['href' => route('transfers.index'), 'active' => request()->routeIs('transfers.*'), 'label' => __('transfers.nav'), 'icon' => 'transfer'],
        ['href' => route('analytics.index'), 'active' => request()->routeIs('analytics.*'), 'label' => __('analytics.nav'), 'icon' => 'chart'],
        ['href' => route('budgets.index'), 'active' => request()->routeIs('budgets.*'), 'label' => __('budgets.nav'), 'icon' => 'budget'],
        ['href' => route('categories.index'), 'active' => request()->routeIs('categories.*'), 'label' => __('categories.nav'), 'icon' => 'tags'],
    ];
@endphp

<nav aria-label="{{ __('common.bottom_nav') }}" class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-canvas px-2 pt-1 dark:border-line-dark dark:bg-[#0D0F12] md:hidden" style="padding-bottom: max(0.25rem, env(safe-area-inset-bottom));">
        <div class="flex gap-1 overflow-x-auto">
        @foreach ($navItems as $item)
            <a
                href="{{ $item['href'] }}"
                class="flex min-h-11 min-w-[4.25rem] shrink-0 flex-col items-center justify-center gap-1 py-1 text-[10px] font-medium leading-tight {{ $item['active'] ? 'text-ink dark:text-mist' : 'text-muted dark:text-haze' }}"
                @if ($item['active']) aria-current="page" @endif
            >
                <span @class([
                    'flex h-7 w-12 items-center justify-center rounded-full dark:rounded-[6px]',
                    'bg-accent-muted text-accent-text dark:bg-elevated dark:text-mist' => $item['active'],
                ])>
                    <x-icon :name="$item['icon']" class="h-5 w-5" />
                </span>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
