<x-report-layout
    :barbershop="$barbershop"
    :role-label="$roleLabel"
    title="Servicios más realizados"
    description="Compara los servicios por citas completadas. Este reporte no muestra precios ni ingresos."
>
    <div class="space-y-6">
        <p class="text-sm text-barvelio-muted">
            Del {{ $reportData->from()->format('d/m/Y') }} al {{ $reportData->to()->format('d/m/Y') }}
            <span class="text-barvelio-subtle">·</span>
            Zona horaria: {{ $reportData->timezone() }}
        </p>

        <x-report-filters
            :action="route('tenant.reports.services', $barbershop)"
            :from="$reportData->from()"
            :to="$reportData->to()"
            :barbers="$barberOptions"
            :services="$serviceOptions"
            :barber-id="$barberId"
            :service-id="$serviceId"
        />

        @if ($completedTotal > 0)
            <section class="space-y-4" aria-label="Servicios por citas completadas">
                @foreach ($serviceRows as $service)
                    <article class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5">
                        <div class="flex flex-wrap items-baseline justify-between gap-3">
                            <h2 class="font-semibold text-barvelio-ivory">{{ $service['name'] }}</h2>
                            <p class="text-sm tabular-nums text-barvelio-muted">{{ number_format($service['completed']) }} citas · {{ number_format($service['share'], 1) }}%</p>
                        </div>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-barvelio-surface-muted" role="img" aria-label="{{ number_format($service['share'], 1) }}% de las citas completadas">
                            <div class="h-full rounded-full bg-barvelio-gold" style="width: {{ $service['share'] }}%"></div>
                        </div>
                    </article>
                @endforeach
            </section>
        @else
            <section class="flex min-h-56 flex-col items-center justify-center gap-3 rounded-xl border border-barvelio-border bg-barvelio-surface px-6 py-10 text-center" aria-label="Sin servicios completados">
                <h2 class="text-lg font-semibold text-barvelio-ivory">No hay servicios completados en este periodo</h2>
                <p class="max-w-lg text-sm leading-6 text-barvelio-subtle">Ajusta el periodo o los filtros para consultar otras citas de {{ $barbershop->name }}.</p>
            </section>
        @endif
    </div>
</x-report-layout>
