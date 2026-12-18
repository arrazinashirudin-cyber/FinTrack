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

{{ $navItems }}