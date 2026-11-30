@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-barvelio-gold text-sm font-medium leading-5 text-barvelio-ivory focus:outline-none focus:border-barvelio-gold transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-barvelio-muted hover:text-barvelio-ivory hover:border-barvelio-border focus:outline-none focus:text-barvelio-ivory focus:border-barvelio-gold transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
