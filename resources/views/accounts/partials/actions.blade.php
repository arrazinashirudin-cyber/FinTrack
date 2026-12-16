<div class="flex flex-wrap items-center gap-4">
    <a href="{{ route('accounts.show', $account) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('accounts.view') }}</a>
    <a href="{{ route('accounts.edit', $account) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('accounts.edit') }}</a>
    @if ($account->archived_at)
        <form method="POST" action="{{ route('accounts.restore', $account) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-mist dark:hover:text-white">{{ __('accounts.restore') }}</button>
        </form>
    @else
        <form method="POST" action="{{ route('accounts.archive', $account) }}" onsubmit="return confirm(@js(__('accounts.confirm_archive')));">
            @csrf
            @method('PATCH')
            <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-warning-text dark:text-warning-bright">{{ __('accounts.archive') }}</button>
        </form>
    @endif
</div>
