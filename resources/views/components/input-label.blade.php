@props(['value', 'tone' => 'dark'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm '.($tone === 'light' ? 'text-barvelio-border' : 'text-barvelio-muted')]) }}>
    {{ $value ?? $slot }}
</label>
