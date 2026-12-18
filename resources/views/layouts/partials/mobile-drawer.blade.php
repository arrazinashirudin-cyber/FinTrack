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

<div
    x-data="{
        drawerOpen: false,
        touchStartX: 0,
        touchStartY: 0,
        isSwiping: false,
        activeIndex: @js(array_search(true, array_column($navItems, 'active')) ?: 0),
        indicatorStyle: {},
        init() {
            this.$watch('drawerOpen', value => {
                document.body.classList.toggle('overflow-y-hidden', value);
                document.body.classList.toggle('drawer-open', value);
                this.$dispatch('drawer-toggle', { open: value });
            });
            this.$on('open-drawer', () => this.open());
            this.$on('close-drawer', () => this.close());
            this.$nextTick(() => this.updateIndicator());
        },
        open() {
            this.drawerOpen = true;
            this.$refs.drawer.focus();
            this.$nextTick(() => this.updateIndicator());
        },
        close() {
            this.drawerOpen = false;
        },
        handleTouchStart(e) {
            if (this.drawerOpen) {
                const touch = e.touches[0];
                this.touchStartX = touch.clientX;
                this.touchStartY = touch.clientY;
                this.isSwiping = true;
            } else {
                const touch = e.touches[0];
                if (touch.clientX < 30) {
                    this.touchStartX = touch.clientX;
                    this.touchStartY = touch.clientY;
                    this.isSwiping = true;
                }
            }
        },
        handleTouchMove(e) {
            if (!this.isSwiping) return;
            const touch = e.touches[0];
            const deltaX = touch.clientX - this.touchStartX;
            const deltaY = Math.abs(touch.clientY - this.touchStartY);

            if (deltaY > Math.abs(deltaX)) {
                this.isSwiping = false;
                return;
            }

            if (this.drawerOpen) {
                if (deltaX < -50) {
                    e.preventDefault();
                }
            } else {
                if (deltaX > 50) {
                    e.preventDefault();
                }
            }
        },
        handleTouchEnd(e) {
            if (!this.isSwiping) return;
            const touch = e.changedTouches[0];
            const deltaX = touch.clientX - this.touchStartX;
            const deltaY = Math.abs(touch.clientY - this.touchStartY);

            if (deltaY > Math.abs(deltaX)) {
                this.isSwiping = false;
                return;
            }

            if (this.drawerOpen) {
                if (deltaX < -80) {
                    this.close();
                }
            } else {
                if (deltaX > 80) {
                    this.open();
                }
            }
            this.isSwiping = false;
        },
        handleBackdropClick() {
            this.close();
        },
        handleNavClick(index) {
            this.activeIndex = index;
            this.updateIndicator();
            this.close();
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
                top: (rect.top - navRect.top) + 'px'
            };
        }
    }"
    @touchstart.window="handleTouchStart($event)"
    @touchmove.window.passive="handleTouchMove($event)"
    @touchend.window="handleTouchEnd($event)"
    class="md:hidden"
>
    <div
        x-show="drawerOpen"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-40 bg-black/40 dark:bg-black/60"
        @click="handleBackdropClick()"
        aria-hidden="true"
    ></div>

    <aside
        x-show="drawerOpen"
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="opacity-0 -translate-x-full"
        x-transition:enter-end="opacity-100 translate-x-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="opacity-100 translate-x-0"
        x-transition:leave-end="opacity-0 -translate-x-full"
        class="fixed inset-y-0 left-0 z-50 w-[18rem] max-w-[85vw] bg-canvas border-r border-line dark:border-line-dark dark:bg-[#0D0F12] flex flex-col shadow-xl"
        role="dialog"
        aria-modal="true"
        aria-label="{{ __('common.main_nav') }}"
        ref="drawer"
        tabindex="-1"
    >
        <div class="flex h-16 items-center justify-between px-4 border-b border-line dark:border-line-dark">
            <x-brand :href="route('dashboard')" mark-only class="min-w-0" />
            <button
                type="button"
                @click="close()"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md text-slateblue hover:bg-surface dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist transition-colors"
                aria-label="{{ __('common.close_drawer') }}"
            >
                <x-icon name="chevron-left" class="h-5 w-5 rotate-180" />
            </button>
        </div>

        <nav x-ref="nav" class="flex flex-1 flex-col gap-1 px-3 py-4 overflow-y-auto relative" aria-label="{{ __('common.main_nav') }}">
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
                    @if ($item['active']) aria-current="page" @endif
                    @click="handleNavClick({{ $index }})"
                >
                    <x-icon :name="$item['icon']" @class(['h-5 w-5', 'text-accent-text dark:text-mist' => $item['active']]) />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="flex flex-col gap-4 border-t border-line p-4 dark:border-line-dark">
            <div class="flex items-center justify-between gap-2">
                <x-theme-switcher />
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-medium text-muted dark:text-haze">{{ __('common.appearance') }}</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-line bg-accent-muted text-xs font-semibold text-ink dark:border-[#2C313A] dark:bg-elevated dark:text-mist">{{ $initials }}</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-ink dark:text-mist">{{ Auth::user()->name }}</p>
                    <p class="truncate text-xs text-muted dark:text-haze">{{ Auth::user()->email }}</p>
                </div>
            </div>

            <div class="flex flex-col gap-1">
                <a href="{{ route('profile.edit') }}" @click="handleNavClick(99)" class="flex min-h-11 items-center gap-2 rounded-md px-2 text-sm font-medium text-slateblue hover:bg-surface dark:rounded-[6px] dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist transition-colors">
                    <x-icon name="user" class="h-4 w-4" />
                    {{ __('profile.nav') }}
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" @click="handleNavClick(99)" class="flex min-h-11 w-full items-center gap-2 rounded-md px-2 text-sm font-medium text-slateblue hover:bg-surface dark:rounded-[6px] dark:text-haze dark:hover:bg-[#15181D] dark:hover:text-mist transition-colors">
                        <x-icon name="logout" class="h-4 w-4" />
                        {{ __('auth.logout') }}
                    </button>
                </form>
            </div>
        </div>
    </aside>
</div>