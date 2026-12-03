@props(['label', 'value', 'context', 'icon' => null, 'progress' => null, 'tone' => 'brand', 'compact' => false])

@php
    $iconTone = match ($tone) {
        'success' => 'bg-emerald-400/10 text-emerald-300',
        'warning' => 'bg-amber-400/10 text-amber-300',
        'info' => 'bg-sky-400/10 text-sky-300',
        default => 'bg-barvelio-gold/10 text-barvelio-gold-soft',
    };
@endphp

<article {{ $attributes->class(['flex min-h-28 flex-col justify-between rounded-xl border border-barvelio-border bg-barvelio-surface p-4']) }}>
    <div class="flex items-start justify-between gap-3">
        <h2 class="min-w-0 text-sm font-medium leading-5 text-barvelio-muted">{{ $label }}</h2>
        @if ($icon)
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $iconTone }}" aria-hidden="true">
                <x-ui.icon :name="$icon" class="h-6 w-6" />
            </span>
        @endif
    </div>
    <div class="mt-2 flex items-end justify-between gap-3">
        <p class="min-w-0 break-words font-bold tabular-nums tracking-tight text-barvelio-ivory {{ $compact ? 'text-2xl sm:text-3xl' : 'text-3xl sm:text-4xl' }}">{{ $value }}</p>
        @if ($progress !== null)
            <span class="text-sm font-semibold tabular-nums text-barvelio-muted">{{ $progress }}%</span>
        @endif
    </div>
    @if ($progress !== null)
        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-barvelio-surface-muted" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
            <div class="h-full rounded-full bg-barvelio-gold" style="width: {{ $progress }}%"></div>
        </div>
    @endif
    <p class="mt-1 text-sm leading-5 text-barvelio-muted">{{ $context }}</p>
</article>
