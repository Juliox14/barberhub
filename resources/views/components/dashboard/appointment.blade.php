@props(['appointment', 'date', 'showBarber' => false, 'showPrice' => false, 'isNext' => false, 'nextLabel' => 'Próxima cita'])

<article {{ $attributes->class(['min-w-0 rounded-xl border bg-barvelio-surface p-4', 'border-barvelio-gold/50 shadow-[inset_2px_0_0_0_var(--bh-gold)]' => $isNext, 'border-barvelio-border' => ! $isNext]) }}>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex min-w-0 items-start gap-3 sm:gap-4">
            <time datetime="{{ $date }}T{{ $appointment['start'] }}" class="shrink-0 text-lg font-bold tabular-nums text-barvelio-gold-soft sm:text-xl">{{ $appointment['start'] }}</time>
            <div class="min-w-0 space-y-1">
                <h3 class="break-words font-semibold text-barvelio-ivory">{{ $appointment['customer'] }}</h3>
                <p class="break-words text-sm text-barvelio-muted">{{ $appointment['service'] }}</p>
                @if ($showBarber)
                    <p class="break-words text-xs text-barvelio-subtle">{{ $appointment['barber'] }}</p>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2">
            @if ($isNext)
                <span class="inline-flex rounded-full border border-barvelio-gold/30 bg-barvelio-gold/10 px-2.5 py-1 text-xs font-semibold text-barvelio-gold-soft">{{ $nextLabel }}</span>
            @endif
            <span class="inline-flex max-w-full items-center rounded-full border border-barvelio-border px-2.5 py-1 text-xs font-medium text-barvelio-muted">{{ $appointment['status_label'] }}</span>
        </div>
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-barvelio-subtle">
        <span>{{ $appointment['start'] }}–{{ $appointment['end'] }} · {{ $appointment['duration'] }} min</span>
        @if ($showPrice && $appointment['price'])
            <span>Precio del servicio: {{ $appointment['price'] }}</span>
        @endif
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-3">
        <a href="{{ $appointment['url'] }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-barvelio-gold-soft hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Ver detalles</a>
        @if ($appointment['can_complete'] && $appointment['complete_url'])
            <form method="POST" action="{{ $appointment['complete_url'] }}">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-barvelio-border px-3 text-sm font-semibold text-barvelio-ivory hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Completar cita</button>
            </form>
        @endif
    </div>
</article>
