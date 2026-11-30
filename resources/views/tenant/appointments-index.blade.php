<x-tenant-layout :barbershop="$barbershop" :role-label="$roleLabel" active-page="appointments" :can-manage-members="$canManageMembers">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-[-0.03em] text-barvelio-ivory sm:text-3xl">Agenda</h1>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-barvelio-subtle">
                    {{ $canManageAppointments ? 'Consulta y organiza las citas programadas de la barbería.' : 'Consulta tus citas programadas para este día.' }}
                </p>
            </div>
            <div class="flex flex-wrap items-end gap-3">
                <form method="GET" action="{{ route('tenant.appointments.index', $barbershop) }}" class="flex items-end gap-3">
                    <div>
                        <label for="date" class="mb-1.5 block text-xs font-medium text-barvelio-muted">Fecha</label>
                        <input id="date" name="date" type="date" value="{{ $date }}" class="block min-h-11 rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                    </div>
                    <button type="submit" class="min-h-11 rounded-lg border border-barvelio-border px-3.5 py-2 text-sm font-semibold text-barvelio-ivory hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Ver día</button>
                </form>
                @if ($canCreateAppointments)
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-4 py-2 text-sm font-semibold text-barvelio-dark hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold"
                        data-slide-over-trigger
                        x-on:click="$dispatch('form-slide-over-open', { id: 'create-appointment' })"
                    >
                        Crear cita
                    </button>
                @endif
            </div>
        </header>

        <section class="overflow-hidden rounded-xl border border-barvelio-border bg-barvelio-surface" aria-labelledby="appointments-heading">
            <header class="flex flex-col gap-2 border-b border-barvelio-border px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 id="appointments-heading" class="font-semibold text-barvelio-ivory">Citas del {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</h2>
                </div>
                <span class="inline-flex w-fit items-center rounded-lg border border-barvelio-border bg-barvelio-surface/70 px-3 py-2 text-sm text-barvelio-muted">
                    {{ $appointments->count() }} {{ $appointments->count() === 1 ? 'cita' : 'citas' }}
                </span>
            </header>
            @if ($appointments->isNotEmpty())
                <div class="hidden grid-cols-[7rem_minmax(0,1fr)_minmax(8rem,0.7fr)_16rem] gap-4 border-b border-barvelio-border px-6 py-3 text-xs font-semibold uppercase tracking-wide text-barvelio-subtle lg:grid">
                    <x-sortable-grid-heading column="time" label="Hora" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                    <span class="inline-flex items-center gap-3"><x-sortable-grid-heading column="customer" label="Cliente" :sort="$sortState['sort']" :direction="$sortState['direction']" /><x-sortable-grid-heading column="service" label="Servicio" :sort="$sortState['sort']" :direction="$sortState['direction']" /></span>
                    <x-sortable-grid-heading column="barber" label="Barbero" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                    <span class="text-right">Acciones</span>
                </div>
                <div class="divide-y divide-barvelio-border">
                    @foreach ($appointments as $appointment)
                        <article class="grid gap-4 px-5 py-5 sm:px-6 lg:grid-cols-[7rem_minmax(0,1fr)_minmax(8rem,0.7fr)_16rem] lg:items-center">
                            <time datetime="{{ $appointment->starts_at->format('Y-m-d\\TH:i:s') }}" class="text-lg font-semibold tabular-nums text-barvelio-gold-soft">{{ $appointment->starts_at->format('H:i') }}</time>
                            <div class="min-w-0">
                                <h3 class="truncate font-semibold text-barvelio-ivory">{{ $appointment->customer?->name ?? 'Cliente sin registrar' }}</h3>
                                <p class="mt-1 text-sm text-barvelio-subtle">{{ $appointment->service->name }}</p>
                            </div>
                            <p class="text-sm text-barvelio-muted">{{ $appointment->barber->display_name }}</p>
                            <div role="group" aria-label="Acciones de la cita" class="grid grid-cols-2 gap-2 border-t border-barvelio-border pt-4 lg:border-0 lg:pt-0">
                                @if ($appointment->hasStarted($barbershop->timezone))
                                    <form method="POST" action="{{ route('tenant.appointments.complete', [$barbershop, $appointment]) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-lg border border-transparent bg-barvelio-gold px-3 py-2 text-sm font-bold text-barvelio-dark transition-colors hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface">Completar</button>
                                    </form>
                                @endif
                                <button type="button" class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-lg border border-barvelio-border bg-barvelio-surface-muted/60 px-3 py-2 text-sm font-semibold text-barvelio-ivory transition-colors hover:border-barvelio-border hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface" data-slide-over-trigger x-on:click="$dispatch('form-slide-over-open', { id: 'reschedule-appointment-{{ $appointment->id }}' })">Reprogramar</button>
                                @if ($appointment->hasStarted($barbershop->timezone))
                                    <form method="POST" action="{{ route('tenant.appointments.no-show', [$barbershop, $appointment]) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-lg border border-transparent px-3 py-2 text-sm font-medium text-barvelio-muted transition-colors hover:bg-barvelio-surface-muted hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface">No asistió</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('tenant.appointments.cancel', [$barbershop, $appointment]) }}" onsubmit="return confirm('¿Cancelar esta cita? Esta acción no se puede deshacer.')">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-lg border border-transparent px-3 py-2 text-sm font-medium text-rose-300 transition-colors hover:border-rose-500/40 hover:bg-rose-500/10 hover:text-rose-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-300 focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface">Cancelar cita</button>
                                </form>
                            </div>
                            @if ($canManageAppointments)
                                @php($recoverableEvents = $appointment->events->filter(fn ($event) => in_array($event->event_kind, ['rescheduled', 'cancelled', 'completed', 'no_show', 'restored'], true) && $event->before_starts_at !== null && $event->after_starts_at !== null && in_array($event->before_status, [\App\Models\Appointment::STATUS_SCHEDULED, \App\Models\Appointment::STATUS_CANCELLED, \App\Models\Appointment::STATUS_COMPLETED, \App\Models\Appointment::STATUS_NO_SHOW], true) && $event->getRawOriginal('after_starts_at') === $appointment->getRawOriginal('starts_at') && $event->after_status === $appointment->status))
                                @if ($recoverableEvents->isNotEmpty())
                                    <details class="text-sm lg:col-span-4">
                                        <summary class="cursor-pointer text-barvelio-gold-soft underline underline-offset-4">Historial recuperable</summary>
                                        <p class="mt-2 max-w-3xl leading-6 text-barvelio-subtle">Solo se pueden recuperar fecha y estado registrados. El barbero, servicio y cliente no están guardados en este historial.</p>
                                        <ul class="mt-3 space-y-3">
                                            @foreach ($recoverableEvents as $historyEvent)
                                                <li class="space-y-2 rounded-lg border border-barvelio-border p-3 sm:p-4">
                                                    <h4 class="font-semibold text-barvelio-ivory">{{ $historyEvent->label() }}</h4>
                                                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                                                        <div>
                                                            <dt class="text-xs font-medium text-barvelio-subtle">Valor anterior</dt>
                                                            <dd class="mt-1 flex flex-wrap items-center gap-2 text-barvelio-muted">
                                                                <time datetime="{{ $historyEvent->getRawOriginal('before_starts_at') }}">{{ \Illuminate\Support\Carbon::parse($historyEvent->getRawOriginal('before_starts_at'))->format('d/m/Y H:i') }}</time>
                                                                @include('tenant.partials.appointment-status-badge', ['status' => $historyEvent->before_status])
                                                            </dd>
                                                        </div>
                                                        <div>
                                                            <dt class="text-xs font-medium text-barvelio-subtle">Valor actual registrado</dt>
                                                            <dd class="mt-1 flex flex-wrap items-center gap-2 text-barvelio-muted">
                                                                <time datetime="{{ $historyEvent->getRawOriginal('after_starts_at') }}">{{ \Illuminate\Support\Carbon::parse($historyEvent->getRawOriginal('after_starts_at'))->format('d/m/Y H:i') }}</time>
                                                                @include('tenant.partials.appointment-status-badge', ['status' => $historyEvent->after_status])
                                                            </dd>
                                                        </div>
                                                    </dl>
                                                    <a class="inline-flex min-h-11 items-center text-sm font-semibold text-barvelio-gold-soft underline underline-offset-4 hover:text-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('tenant.appointments.restore.show', [$barbershop, $appointment, 'event' => $historyEvent->id]) }}">Revisar y recuperar este cambio</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            @endif
                        </article>
                        <x-form-slide-over
                            id="reschedule-appointment-{{ $appointment->id }}"
                            title="Reprogramar cita"
                            description="El horario se valida con la duración del servicio y la disponibilidad del barbero."
                            :open="old('form_context') === 'reschedule-appointment-'.$appointment->id"
                        >
                            <form id="appointment-reschedule-{{ $appointment->id }}" method="POST" action="{{ route('tenant.appointments.reschedule', [$barbershop, $appointment]) }}" class="space-y-5">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="form_context" value="reschedule-appointment-{{ $appointment->id }}">
                                <div>
                                    <label for="starts_at_{{ $appointment->id }}" class="mb-2 block text-sm font-semibold text-barvelio-muted">Nuevo inicio</label>
                                    <input id="starts_at_{{ $appointment->id }}" name="starts_at" type="datetime-local" value="{{ old('form_context') === 'reschedule-appointment-'.$appointment->id ? old('starts_at') : $appointment->starts_at->format('Y-m-d\\TH:i') }}" required class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                                </div>
                            </form>
                            <x-slot:footer>
                                <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-barvelio-border px-4 py-2.5 text-sm font-semibold text-barvelio-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" x-on:click="hidePanel()">Volver</button>
                                <button type="submit" form="appointment-reschedule-{{ $appointment->id }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-5 py-2.5 text-sm font-semibold text-barvelio-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Guardar horario</button>
                            </x-slot:footer>
                        </x-form-slide-over>
                    @endforeach
                </div>
            @else
                <div class="px-5 py-14 text-center sm:px-6">
                    <h3 class="font-semibold text-barvelio-ivory">No hay citas programadas</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-barvelio-subtle">
                        {{ $canManageAppointments ? 'Cuando se agende una cita para este día, aparecerá aquí.' : 'No tienes citas programadas para este día.' }}
                    </p>
                </div>
            @endif
        </section>

        @if ($restorableAppointments->isNotEmpty())
            <section class="space-y-4" aria-labelledby="closed-appointment-history-heading">
                <header>
                    <h2 id="closed-appointment-history-heading" class="text-lg font-semibold text-barvelio-ivory">Historial de citas finalizadas</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-barvelio-subtle">Las fechas y estados almacenados pueden restaurarse si el historial coincide con el valor actual.</p>
                </header>
                <div class="divide-y divide-barvelio-border overflow-hidden rounded-xl border border-barvelio-border bg-barvelio-surface">
                    @foreach ($restorableAppointments as $historicalAppointment)
                        @php($recoverableEvents = $historicalAppointment->events->filter(fn ($event) => in_array($event->event_kind, ['rescheduled', 'cancelled', 'completed', 'no_show', 'restored'], true) && $event->before_starts_at !== null && $event->after_starts_at !== null && in_array($event->before_status, [\App\Models\Appointment::STATUS_SCHEDULED, \App\Models\Appointment::STATUS_CANCELLED, \App\Models\Appointment::STATUS_COMPLETED, \App\Models\Appointment::STATUS_NO_SHOW], true) && $event->getRawOriginal('after_starts_at') === $historicalAppointment->getRawOriginal('starts_at') && $event->after_status === $historicalAppointment->status))
                        @if ($recoverableEvents->isNotEmpty())
                            <article class="space-y-3 px-5 py-5 sm:px-6">
                                <h3 class="break-words text-base font-semibold text-barvelio-ivory">{{ $historicalAppointment->customer?->name ?? 'Cliente sin registrar' }}</h3>
                                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt class="text-xs font-medium text-barvelio-subtle">Fecha y hora</dt>
                                        <dd class="mt-1 flex flex-wrap items-center gap-2 text-barvelio-muted">
                                            <time datetime="{{ $historicalAppointment->getRawOriginal('starts_at') }}">{{ \Illuminate\Support\Carbon::parse($historicalAppointment->getRawOriginal('starts_at'))->format('d/m/Y') }} · {{ \Illuminate\Support\Carbon::parse($historicalAppointment->getRawOriginal('starts_at'))->format('H:i') }}</time>
                                            @include('tenant.partials.appointment-status-badge', ['status' => $historicalAppointment->status])
                                        </dd>
                                    </div>
                                </dl>
                                <ul class="space-y-3">
                                    @foreach ($recoverableEvents as $historyEvent)
                                        <li class="space-y-2 rounded-lg border border-barvelio-border p-3 sm:p-4">
                                            <h4 class="font-semibold text-barvelio-ivory">{{ $historyEvent->label() }}</h4>
                                            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                                                <div>
                                                    <dt class="text-xs font-medium text-barvelio-subtle">Valor anterior</dt>
                                                    <dd class="mt-1 flex flex-wrap items-center gap-2 text-barvelio-muted">
                                                        <time datetime="{{ $historyEvent->getRawOriginal('before_starts_at') }}">{{ \Illuminate\Support\Carbon::parse($historyEvent->getRawOriginal('before_starts_at'))->format('d/m/Y') }} · {{ \Illuminate\Support\Carbon::parse($historyEvent->getRawOriginal('before_starts_at'))->format('H:i') }}</time>
                                                        @include('tenant.partials.appointment-status-badge', ['status' => $historyEvent->before_status])
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs font-medium text-barvelio-subtle">Valor actual registrado</dt>
                                                    <dd class="mt-1 flex flex-wrap items-center gap-2 text-barvelio-muted">
                                                        <time datetime="{{ $historyEvent->getRawOriginal('after_starts_at') }}">{{ \Illuminate\Support\Carbon::parse($historyEvent->getRawOriginal('after_starts_at'))->format('d/m/Y') }} · {{ \Illuminate\Support\Carbon::parse($historyEvent->getRawOriginal('after_starts_at'))->format('H:i') }}</time>
                                                        @include('tenant.partials.appointment-status-badge', ['status' => $historyEvent->after_status])
                                                    </dd>
                                                </div>
                                            </dl>
                                            <a class="inline-flex min-h-11 items-center text-sm font-semibold text-barvelio-gold-soft underline underline-offset-4 hover:text-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('tenant.appointments.restore.show', [$barbershop, $historicalAppointment, 'event' => $historyEvent->id]) }}">Revisar y recuperar este cambio</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </article>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        @if ($canCreateAppointments)
            <x-form-slide-over
                id="create-appointment"
                title="Crear cita"
                description="La duración y disponibilidad se validan según el servicio y los horarios configurados."
                :open="old('form_context', request()->query('create') === 'appointment' ? 'create-appointment' : null) === 'create-appointment'"
            >
                <x-appointment-create-form
                    :barbershop="$barbershop"
                    :date="$date"
                    :can-manage-appointments="$canManageAppointments"
                    :barbers="$barbers"
                    :services="$services"
                    :customers="$customers"
                    :selected-barber-id="$barber?->id"
                />
                <x-slot:footer>
                    <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-barvelio-border px-4 py-2.5 text-sm font-semibold text-barvelio-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" x-on:click="hidePanel()">Cancelar</button>
                    <button type="submit" form="appointment-create" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-5 py-2.5 text-sm font-semibold text-barvelio-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Guardar cita</button>
                </x-slot:footer>
            </x-form-slide-over>
        @endif
    </div>
</x-tenant-layout>
