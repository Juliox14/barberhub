@props(['label', 'value', 'description'])

<article class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5">
    <h2 class="text-sm font-medium text-barvelio-muted">{{ $label }}</h2>
    <p class="mt-2 text-3xl font-bold tabular-nums tracking-tight text-white">{{ number_format((int) $value) }}</p>
    <p class="mt-3 text-xs leading-5 text-barvelio-muted">{{ $description }}</p>
</article>
