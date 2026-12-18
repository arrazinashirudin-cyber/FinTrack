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

<aside
    x-data="{
        collapsed: JSON.parse(localStorage.getItem('fintrack-sidebar-collapsed') || 'false'),
        activeIndex: @js(array_search(true, array_column($navItems, 'active')) ?: 0),
        indicatorStyle: {},
        init() {
            this.$watch('collapsed', value => {
                localStorage.setItem('fintrack-sidebar-collapsed', JSON.stringify(value));
                document.documentElement.style.setProperty('--sidebar-width', value ? '4.5rem' : '15rem');
            });
            document.documentElement.style.setProperty('--sidebar-width', this.collapsed ? '4.5rem' : '15rem');
            this.$nextTick(() => this.updateIndicator());
        },
        toggle() {
            this.collapsed = !this.collapsed;
        },
        setActive(index) {
            this.activeIndex = index;
            this.updateIndicator();
        },
        updateIndicator() {
            const nav = this.$refs.nav;
            if (!nav) return;
            const items = nav.querySelectorAll('a[data-nav-index]');
            const activeItem = items[this.activeIndex];
            if (!activeItem) return;
            const rect = activeItem.getBoundingClientRect();
            const navRect = nav.getBoundingClientRect();
            this.indicatorStyle = {
                height: rect.height + 'px',
                top: (rect.top - navRect.top) + 'px',
                opacity: this.collapsed ? '0' : '1'
            };
        }
    }"
    class="hidden border-line bg-canvas md:flex md:min-h-screen md:flex-col md:border-r dark:border-line-dark dark:bg-[#0D0F12]"
    style="width: var(--sidebar-width, 15rem); transition: width 250ms ease;"
    x-bind:class="{ 'sidebar-collapsed': collapsed }"
    @collapse-sidebar.window="collapsed = true"
    @expand-sidebar.window="collapsed = false"
    @toggle-sidebar.window="toggle()"
    aria-label="{{ __('common.main_nav') }}"
>
    <div class="flex h-16 items-center justify-between px-4 border-b border-line dark:border-line-dark">
        <x-brand :href="route('dashboard')" class="min-w-0" />
        <button
            type="button"
            @click="toggle()"
            :aria-expanded="!collapsed"
            :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md text-slateblue hover:bg-surface dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist transition-colors"
            aria-controls="sidebar-nav"
        >
            <span x-bind:class="{ 'rotate-180': collapsed }" class="transition-transform duration-250">
                <x-icon name="chevron-left" class="h-5 w-5" />
            </span>
        </button>
    </div>

    <nav id="sidebar-nav" x-ref="nav" class="flex flex-1 flex-col gap-1 px-3 py-4 overflow-y-auto relative" aria-label="{{ __('common.main_nav') }}">
        <!-- Animated active indicator -->
        <div
            x-ref="indicator"
            class="absolute left-3 right-3 pointer-events-none nav-indicator z-0"
            :style="indicatorStyle"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 scale-y-50"
            x-transition:enter-end="opacity-100 scale-y-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 scale-y-100"
            x-transition:leave-end="opacity-0 scale-y-50"
        >
            <div class="h-full rounded-md bg-accent-muted/50 dark:bg-elevated/50"></div>
        </div>

        @foreach ($navItems as $index => $item)
            <a
                href="{{ $item['href'] }}"
                data-nav-index="{{ $index }}"
                @class([
                    'flex min-h-11 items-center gap-3 rounded-md px-3 text-sm font-medium dark:rounded-[6px] transition-colors relative z-10 nav-item',
                    'bg-accent-muted text-ink dark:bg-elevated dark:text-mist' => $item['active'],
                    'text-slateblue hover:bg-surface dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist' => ! $item['active'],
                ])
                x-bind:class="{ 'justify-center px-0': collapsed }"
                @if ($item['active']) aria-current="page" @endif
                :title="collapsed ? '{{ $item['label'] }}' : ''"
                :aria-label="collapsed ? '{{ $item['label'] }}' : ''"
                @click="setActive({{ $index }})"
            >
                <x-icon :name="$item['icon']" @class(['h-5 w-5 shrink-0', 'text-accent-text dark:text-mist' => $item['active']]) />
                <span
                    x-show="!collapsed"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 scale-y-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="truncate whitespace-nowrap"
                >
                    {{ $item['label'] }}
                </span>
            </a>
        @endforeach
    </nav>

    <div class="flex flex-col gap-4 border-t border-line p-4 dark:border-line-dark">
        <div class="flex items-center justify-between gap-2">
            <x-theme-switcher />
            <div x-show="!collapsed" x-transition class="flex-1 min-w-0">
                <p class="text-xs font-medium text-muted dark:text-haze">{{ __('common.appearance') }}</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-line bg-accent-muted text-xs font-semibold text-ink dark:border-[#2C313A] dark:bg-elevated dark:text-mist">{{ $initials }}</span>
            <div x-show="!collapsed" x-transition class="min-w-0">
                <p class="truncate text-sm font-medium text-ink dark:text-mist">{{ Auth::user()->name }}</p>
                <p class="truncate text-xs text-muted dark:text-haze">{{ Auth::user()->email }}</p>
            </div>
        </div>

        <div class="flex flex-col gap-1">
            <a href="{{ route('profile.edit') }}" @class([
                'flex min-h-11 items-center gap-2 rounded-md px-2 text-sm font-medium text-slateblue hover:bg-surface dark:rounded-[6px] dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist transition-colors',
                'justify-center px-0' => false,
            ]) x-bind:class="{ 'justify-center px-0': collapsed }" :aria-label="collapsed ? '{{ __('profile.nav') }}' : ''">
                <x-icon name="user" class="h-4 w-4 shrink-0" />
                <span x-show="!collapsed" x-transition>{{ __('profile.nav') }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" @class([
                    'flex min-h-11 w-full items-center gap-2 rounded-md px-2 text-sm font-medium text-slateblue hover:bg-surface dark:rounded-[6px] dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist transition-colors',
                    'justify-center px-0' => false,
                ]) x-bind:class="{ 'justify-center px-0': collapsed }" :aria-label="collapsed ? '{{ __('auth.logout') }}' : ''">
                    <x-icon name="logout" class="h-4 w-4 shrink-0" />
                    <span x-show="!collapsed" x-transition>{{ __('auth.logout') }}</span>
                </button>
            </form>
        </div>
    </div>
</aside>