<div class="mx-auto flex max-w-7xl flex-col gap-5 sm:gap-6">
    <header class="order-1 flex flex-col gap-4 rounded-2xl border border-barvelio-border bg-barvelio-surface p-5 sm:flex-row sm:items-end sm:justify-between sm:p-6">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-barvelio-gold-soft">{{ $dashboard['date_label'] }} <span aria-hidden="true">·</span> {{ $dashboard['now_label'] }}</p>
            <h1 class="mt-2 text-2xl font-bold tracking-[-0.03em] text-barvelio-ivory sm:text-3xl">Mi jornada</h1>
            <p class="mt-1 text-sm text-barvelio-muted">Hola, {{ $dashboard['greeting'] }} <span class="text-barvelio-subtle">· {{ $barbershop->name }}</span></p>
            <p class="mt-3 inline-flex items-center gap-2 text-xs font-medium text-barvelio-subtle"><span class="h-2 w-2 rounded-full bg-barvelio-gold" aria-hidden="true"></span>{{ $dashboard['schedule']['label'] }}@if ($dashboard['schedule']['state_label'] !== $dashboard['schedule']['label']) · {{ $dashboard['schedule']['state_label'] }}@endif</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @if ($dashboard['can_switch'])
                <nav class="flex rounded-lg border border-barvelio-border p-1" aria-label="Cambiar vista del dashboard">
                    <a href="{{ route('tenant.dashboard', ['barbershop' => $barbershop, 'view' => 'business']) }}" class="rounded-md px-3 py-2 text-xs font-medium text-barvelio-muted hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Mi negocio</a>
                    <a href="{{ route('tenant.dashboard', ['barbershop' => $barbershop, 'view' => 'personal']) }}" aria-current="page" class="rounded-md bg-barvelio-gold/10 px-3 py-2 text-xs font-semibold text-barvelio-gold-soft">Mi jornada</a>
                </nav>
            @endif
            @if ($dashboard['permissions']['create'])
                <a href="{{ route('tenant.appointments.index', ['barbershop' => $barbershop, 'create' => 'appointment']) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-4 text-sm font-semibold text-barvelio-dark hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface">Nueva cita <span class="ml-2" aria-hidden="true">+</span></a>
            @endif
        </div>
    </header>

    <section class="order-3 grid grid-cols-2 gap-3 sm:order-2 lg:grid-cols-4" aria-label="Resumen de mi jornada">
        <x-dashboard.metric label="Mis citas" :value="$dashboard['metrics']['total']" context="Hoy" />
        <x-dashboard.metric label="Completadas" :value="$dashboard['metrics']['completed']" context="Citas atendidas" />
        <x-dashboard.metric label="Restantes" :value="$dashboard['metrics']['remaining']" context="En mi agenda" />
        <x-dashboard.metric label="Ocupación" :value="$dashboard['metrics']['occupancy'] === null ? '—' : $dashboard['metrics']['occupancy'].'%'" :context="$dashboard['metrics']['occupancy'] === null ? 'Disponibilidad no calculable' : $dashboard['metrics']['available_minutes'].' min de jornada'" />
    </section>

    <section class="order-2 overflow-hidden rounded-2xl border border-barvelio-gold/30 bg-gradient-to-br from-barvelio-surface via-barvelio-surface to-barvelio-gold/10 sm:order-3" aria-labelledby="next-appointment-heading">
        <div class="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
            <div class="min-w-0">
                @if ($dashboard['next'])
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-barvelio-gold-soft">{{ $dashboard['next_label'] }}</p>
                    <h2 id="next-appointment-heading" class="mt-3 break-words text-2xl font-bold tracking-tight text-barvelio-ivory sm:text-3xl">{{ $dashboard['next']['customer'] }}</h2>
                    <p class="mt-2 break-words text-base text-barvelio-muted">{{ $dashboard['next']['service'] }}</p>
                    <p class="mt-4 text-sm font-semibold text-barvelio-ivory"><time datetime="{{ $dashboard['date'] }}T{{ $dashboard['next']['start'] }}">{{ $dashboard['next']['start'] }}</time>–{{ $dashboard['next']['end'] }} <span class="font-normal text-barvelio-subtle">· {{ $dashboard['next']['duration'] }} min</span></p>
                    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs text-barvelio-subtle">
                        <span class="rounded-full border border-barvelio-border px-2.5 py-1.5">{{ $dashboard['next']['status_label'] }}</span>
                        @if ($dashboard['next']['price'])
                            <span>Precio del servicio: {{ $dashboard['next']['price'] }}</span>
                        @endif
                    </div>
                    <p class="mt-4 max-w-2xl text-sm leading-6 text-barvelio-muted">{{ $dashboard['next_context'] }}</p>
                @else
                    <h2 id="next-appointment-heading" class="mt-3 text-2xl font-bold tracking-tight text-barvelio-ivory sm:text-3xl">{{ $dashboard['next_empty_title'] }}</h2>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-barvelio-muted">{{ $dashboard['next_context'] }}</p>
                    @if ($dashboard['schedule']['next_working_day'])
                        <p class="mt-3 text-sm text-barvelio-subtle">Próxima jornada: {{ $dashboard['schedule']['next_working_day'] }}</p>
                    @endif
                @endif
            </div>
            @if ($dashboard['next'])
                <div class="flex flex-wrap items-center gap-3 lg:justify-end">
                    <a href="{{ $dashboard['next']['url'] }}" class="inline-flex min-h-11 items-center rounded-lg border border-barvelio-border px-4 text-sm font-semibold text-barvelio-ivory hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Ver cita</a>
                    @if ($dashboard['next']['can_complete'] && $dashboard['next']['complete_url'])
                        <form method="POST" action="{{ $dashboard['next']['complete_url'] }}">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-barvelio-gold px-4 text-sm font-semibold text-barvelio-dark hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface">Completar cita</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <div class="order-4 grid items-start gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(18rem,0.85fr)]">
        <section class="min-w-0 rounded-2xl border border-barvelio-border bg-barvelio-surface" aria-labelledby="personal-agenda-heading">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-barvelio-border px-4 py-4 sm:px-5">
                <div>
                    <h2 id="personal-agenda-heading" class="text-lg font-bold text-barvelio-ivory">Mi agenda de hoy</h2>
                    <p class="mt-1 text-xs text-barvelio-subtle">{{ $dashboard['date_label'] }} · {{ count($dashboard['appointments']) }} {{ count($dashboard['appointments']) === 1 ? 'cita' : 'citas' }}</p>
                </div>
                @foreach ($dashboard['links'] as $link)
                    @if ($link['label'] === 'Agenda')
                        <a href="{{ $link['url'] }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-barvelio-gold-soft hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Abrir agenda</a>
                    @endif
                @endforeach
            </header>
            @if (count($dashboard['appointments']) > 0)
                <ol class="divide-y divide-barvelio-border">
                    @foreach ($dashboard['appointments'] as $appointment)
                        <li class="p-3 sm:p-4"><x-dashboard.appointment :appointment="$appointment" :date="$dashboard['date']" :show-price="true" :is-next="$dashboard['next'] && $appointment['id'] === $dashboard['next']['id']" :next-label="$dashboard['next_label']" /></li>
                    @endforeach
                </ol>
            @else
                <p class="px-5 py-8 text-sm text-barvelio-subtle">No tienes citas programadas para hoy.</p>
            @endif
        </section>

        <div class="space-y-5">
            <section class="rounded-2xl border border-barvelio-border bg-barvelio-surface p-4 sm:p-5" aria-labelledby="personal-progress-heading">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 id="personal-progress-heading" class="font-semibold text-barvelio-ivory">Progreso de la jornada</h2>
                        <p class="mt-1 text-xs text-barvelio-subtle">{{ $dashboard['metrics']['completed'] }} completadas · {{ $dashboard['metrics']['remaining'] }} restantes</p>
                    </div>
                    <span class="text-sm font-semibold tabular-nums text-barvelio-gold-soft">{{ $dashboard['metrics']['total'] > 0 ? round($dashboard['metrics']['completed'] / $dashboard['metrics']['total'] * 100) : 0 }}%</span>
                </div>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-barvelio-surface-muted" role="progressbar" aria-label="Citas completadas" aria-valuemin="0" aria-valuemax="{{ max(1, $dashboard['metrics']['total']) }}" aria-valuenow="{{ $dashboard['metrics']['completed'] }}">
                    <div class="h-full rounded-full bg-barvelio-gold" style="width: {{ $dashboard['metrics']['total'] > 0 ? min(100, $dashboard['metrics']['completed'] / $dashboard['metrics']['total'] * 100) : 0 }}%"></div>
                </div>
                @if ($dashboard['schedule']['next_gap'])
                    <p class="mt-3 text-xs leading-5 text-barvelio-subtle">Próximo intervalo libre: {{ $dashboard['schedule']['next_gap'] }}</p>
                @endif
            </section>

            @if (count($dashboard['links']) > 0)
                <nav class="rounded-2xl border border-barvelio-border bg-barvelio-surface p-4 sm:p-5" aria-label="Accesos de mi trabajo">
                    <h2 class="font-semibold text-barvelio-ivory">Accesos rápidos</h2>
                    <ul class="mt-3 grid gap-1 sm:grid-cols-2 xl:grid-cols-1">
                        @foreach ($dashboard['links'] as $link)
                            <li><a href="{{ $link['url'] }}" class="flex min-h-11 items-center justify-between gap-3 rounded-lg px-3 text-sm font-medium text-barvelio-muted hover:bg-barvelio-surface-muted hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold"><span>{{ $link['label'] === 'Agenda' ? 'Mi agenda' : $link['label'] }}</span><span aria-hidden="true">→</span></a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
    </div>
</div>
