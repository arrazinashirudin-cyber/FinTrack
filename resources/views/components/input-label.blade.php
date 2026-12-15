@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-ink dark:text-mist']) }}>
    {{ $value ?? $slot }}
</label>
