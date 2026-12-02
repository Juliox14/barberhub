@props(['label', 'value', 'context', 'icon' => null])

<article {{ $attributes->class(['rounded-xl border border-barvelio-border bg-barvelio-surface p-4 sm:p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h2 class="text-xs font-medium text-barvelio-subtle sm:text-sm">{{ $label }}</h2>
            <p class="mt-2 text-2xl font-bold tabular-nums tracking-tight text-barvelio-ivory sm:text-3xl">{{ $value }}</p>
        </div>
        @if ($icon)
            <span class="shrink-0 rounded-lg bg-barvelio-gold/10 p-2.5 text-barvelio-gold-soft" aria-hidden="true">{{ $icon }}</span>
        @endif
    </div>
    <p class="mt-2 text-xs leading-5 text-barvelio-subtle">{{ $context }}</p>
</article>
