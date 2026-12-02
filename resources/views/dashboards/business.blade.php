<div class="mx-auto max-w-7xl space-y-5 sm:space-y-6">
    <header class="flex flex-col gap-4 rounded-2xl border border-barvelio-border bg-barvelio-surface p-5 sm:flex-row sm:items-end sm:justify-between sm:p-6">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-barvelio-gold-soft">{{ $dashboard['date_label'] }} <span aria-hidden="true">·</span> {{ $dashboard['now_label'] }}</p>
            <h1 class="mt-2 text-2xl font-bold tracking-[-0.03em] text-barvelio-ivory sm:text-3xl">Resumen del negocio</h1>
            <p class="mt-1 text-sm text-barvelio-muted">{{ $barbershop->name }}</p>
            <p class="mt-3 inline-flex items-center gap-2 text-xs font-medium text-barvelio-subtle"><span class="h-2 w-2 rounded-full bg-barvelio-gold" aria-hidden="true"></span>{{ $dashboard['schedule']['label'] }} · {{ $dashboard['schedule']['state_label'] }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @if ($dashboard['can_switch'])
                <nav class="flex rounded-lg border border-barvelio-border p-1" aria-label="Cambiar vista del dashboard">
                    <a href="{{ route('tenant.dashboard', ['barbershop' => $barbershop, 'view' => 'business']) }}" aria-current="page" class="rounded-md bg-barvelio-gold/10 px-3 py-2 text-xs font-semibold text-barvelio-gold-soft">Mi negocio</a>
                    <a href="{{ route('tenant.dashboard', ['barbershop' => $barbershop, 'view' => 'personal']) }}" class="rounded-md px-3 py-2 text-xs font-medium text-barvelio-muted hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Mi jornada</a>
                </nav>
            @endif
            @if ($dashboard['permissions']['create'])
                <a href="{{ route('tenant.appointments.index', ['barbershop' => $barbershop, 'create' => 'appointment']) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-4 text-sm font-semibold text-barvelio-dark hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface">Nueva cita <span class="ml-2" aria-hidden="true">+</span></a>
            @endif
        </div>
    </header>

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5" aria-label="Indicadores operativos">
        <x-dashboard.metric label="Citas de hoy" :value="$dashboard['metrics']['total']" context="Agenda de hoy" />
        <x-dashboard.metric label="Completadas" :value="$dashboard['metrics']['completed']" context="Citas atendidas" />
        <x-dashboard.metric label="Por atender" :value="$dashboard['metrics']['remaining']" context="Citas restantes" />
        <x-dashboard.metric label="Ocupación" :value="$dashboard['metrics']['occupancy'] === null ? '—' : $dashboard['metrics']['occupancy'].'%'" :context="$dashboard['metrics']['occupancy'] === null ? 'Disponibilidad no calculable' : $dashboard['metrics']['available_minutes'].' min de capacidad'" />
        <x-dashboard.metric label="Equipo de hoy" :value="$dashboard['metrics']['working_barbers']" context="Barberos con jornada" />
    </section>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(18rem,0.9fr)]">
        <section class="min-w-0 rounded-2xl border border-barvelio-border bg-barvelio-surface" aria-labelledby="business-appointments-heading">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-barvelio-border px-4 py-4 sm:px-5">
                <div>
                    <h2 id="business-appointments-heading" class="text-lg font-bold text-barvelio-ivory">Próximas citas</h2>
                    <p class="mt-1 text-xs text-barvelio-subtle">{{ $dashboard['date_label'] }} · orden cronológico</p>
                </div>
                <a href="{{ route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => $dashboard['date']]) }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-barvelio-gold-soft hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Ver agenda</a>
            </header>
            @if (count($dashboard['appointments']) > 0)
                <ol class="divide-y divide-barvelio-border">
                    @foreach ($dashboard['appointments'] as $appointment)
                        <li class="p-3 sm:p-4">
                            <x-dashboard.appointment :appointment="$appointment" :date="$dashboard['date']" :show-barber="true" />
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="px-5 py-10 text-center text-sm text-barvelio-subtle">No quedan citas por atender hoy.</p>
            @endif
            <p class="border-t border-barvelio-border px-4 py-3 text-xs text-barvelio-subtle sm:px-5">No hay registros de pago disponibles; el precio de una cita no representa un ingreso cobrado.</p>
        </section>

        <div class="space-y-5">
            <section class="rounded-2xl border border-barvelio-border bg-barvelio-surface" aria-labelledby="business-team-heading">
                <header class="flex items-center justify-between gap-3 border-b border-barvelio-border px-4 py-4 sm:px-5">
                    <div>
                        <h2 id="business-team-heading" class="text-lg font-bold text-barvelio-ivory">Equipo de hoy</h2>
                        <p class="mt-1 text-xs text-barvelio-subtle">Disponibilidad operativa</p>
                    </div>
                    @foreach ($dashboard['links'] as $link)
                        @if ($link['label'] === 'Equipo')
                            <a href="{{ $link['url'] }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Gestionar</a>
                        @endif
                    @endforeach
                </header>
                @if (count($dashboard['team']) > 0)
                    <ul class="divide-y divide-barvelio-border">
                        @foreach ($dashboard['team'] as $member)
                            <li class="flex min-w-0 items-center gap-3 px-4 py-3 sm:px-5">
                                @if ($member['avatar'])
                                    <img src="{{ $member['avatar'] }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
                                @else
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-barvelio-border bg-barvelio-surface-muted text-sm font-semibold text-barvelio-gold-soft" aria-hidden="true">{{ str($member['name'])->substr(0, 1)->upper() }}</span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="break-words text-sm font-semibold text-barvelio-ivory">{{ $member['name'] }}</p>
                                    <p class="mt-1 break-words text-xs text-barvelio-subtle">{{ $member['schedule'] }}</p>
                                </div>
                                <span class="max-w-28 text-right text-xs font-medium text-barvelio-muted">{{ $member['state_label'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="px-5 py-6 text-sm text-barvelio-subtle">No hay barberos con jornada hoy.</p>
                @endif
            </section>

            @if (count($dashboard['attention']) > 0)
                <section class="rounded-2xl border border-barvelio-border bg-barvelio-surface p-4 sm:p-5" aria-labelledby="business-attention-heading">
                    <h2 id="business-attention-heading" class="text-lg font-bold text-barvelio-ivory">Requiere atención</h2>
                    <ul class="mt-3 divide-y divide-barvelio-border">
                        @foreach ($dashboard['attention'] as $item)
                            <li><a href="{{ $item['url'] }}" class="flex min-h-12 items-center justify-between gap-3 py-2 text-sm text-barvelio-muted hover:text-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold"><span>{{ $item['label'] }}</span><span aria-hidden="true">→</span></a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</div>
