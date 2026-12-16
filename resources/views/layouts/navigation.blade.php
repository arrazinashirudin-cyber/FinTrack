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

    $name = trim(Auth::user()->name);
    $words = preg_split('/\s+/u', $name) ?: [];
    $initials = '';

    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
@endphp

<aside class="hidden border-line bg-canvas md:flex md:min-h-screen md:flex-col md:border-r dark:border-line-dark dark:bg-[#0D0F12]">
    <div class="px-4 py-5">
        <x-brand :href="route('dashboard')" mark-only />
    </div>

    <nav class="flex flex-1 flex-col gap-1 px-3" aria-label="{{ __('common.main_nav') }}">
        @foreach ($navItems as $item)
            <a
                href="{{ $item['href'] }}"
                @class([
                    'flex min-h-11 items-center gap-3 rounded-md px-3 text-sm font-medium dark:rounded-[6px]',
                    'bg-accent-muted text-ink dark:bg-elevated dark:text-mist' => $item['active'],
                    'text-slateblue hover:bg-surface dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist' => ! $item['active'],
                ])
                @if ($item['active']) aria-current="page" @endif
            >
                <x-icon :name="$item['icon']" @class(['h-5 w-5', 'text-accent-text dark:text-mist' => $item['active']]) />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="flex flex-col gap-4 border-t border-line p-4 dark:border-line-dark">
        <x-theme-switcher />

        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-line bg-accent-muted text-xs font-semibold text-ink dark:border-[#2C313A] dark:bg-elevated dark:text-mist">{{ $initials }}</span>
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-ink dark:text-mist">{{ Auth::user()->name }}</p>
                <p class="truncate text-xs text-muted dark:text-haze">{{ Auth::user()->email }}</p>
            </div>
        </div>

        <div class="flex flex-col gap-1">
            <a href="{{ route('profile.edit') }}" class="flex min-h-11 items-center gap-2 rounded-md px-2 text-sm font-medium text-slateblue hover:bg-surface dark:rounded-[6px] dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist">
                <x-icon name="user" class="h-4 w-4" />
                {{ __('profile.nav') }}
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex min-h-11 w-full items-center gap-2 rounded-md px-2 text-sm font-medium text-slateblue hover:bg-surface dark:rounded-[6px] dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist">
                    <x-icon name="logout" class="h-4 w-4" />
                    {{ __('auth.logout') }}
                </button>
            </form>
        </div>
    </div>
</aside>
