@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'text-sm font-medium text-income-text dark:text-income-bright']) }}>
        {{ $status }}
    </div>
@endif
