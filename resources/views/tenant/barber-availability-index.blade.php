<x-tenant-layout :barbershop="$barbershop" :role-label="$roleLabel" active-page="barber-availability" :can-manage-members="$canManageMembers">
    <div class="weekly-availability mx-auto max-w-7xl space-y-6" x-data="weeklyAvailability(@js($weekly), @js(route('tenant.barber-availability.week', $barbershop)))" x-on:beforeunload.window="if (dirty) { $event.preventDefault(); $event.returnValue = ''; }">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-[-0.03em] text-barvelio-ivory sm:text-3xl">Horarios del equipo</h1>
                <p class="mt-1 text-sm leading-6 text-barvelio-subtle">Disponibilidad de {{ $barbershop->name }} · Configura una semana que se repite.</p>
            </div>
            <a class="w-fit text-sm text-barvelio-gold underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-barvelio-gold" href="{{ route('tenant.business-hours.index', $barbershop) }}">Ver horarios de apertura</a>
        </header>

        <div class="grid grid-cols-3 gap-2 sm:gap-4" aria-label="Resumen semanal">
            <div class="bh-surface p-3 sm:p-5"><p class="text-xs text-barvelio-muted sm:text-sm">Barberos activos</p><p class="mt-2 text-2xl font-semibold tabular-nums text-barvelio-ivory" x-text="barbers.length">{{ count($weekly['barbers']) }}</p></div>
            <div class="bh-surface p-3 sm:p-5"><p class="text-xs text-barvelio-muted sm:text-sm">Días de apertura</p><p class="mt-2 text-2xl font-semibold tabular-nums text-barvelio-ivory" x-text="days.length">{{ count($weekly['days']) }}</p></div>
            <div class="bh-surface p-3 sm:p-5"><p class="text-xs text-barvelio-muted sm:text-sm">Horas del equipo</p><p class="mt-2 text-2xl font-semibold tabular-nums text-barvelio-gold"><span x-text="totalHours"></span><span class="text-sm font-normal"> h</span></p></div>
        </div>

        <noscript><p class="bh-surface p-4 text-barvelio-gold">Activa JavaScript para configurar y guardar los horarios del equipo.</p></noscript>
        <div x-cloak x-show="message" role="status" class="bh-surface p-4 text-sm text-barvelio-gold" x-text="message"></div>
        <div x-cloak x-show="error" role="alert" class="bh-surface p-4 text-sm text-barvelio-ivory"><p x-text="error"></p><a x-show="stale" href="{{ route('tenant.barber-availability.index', $barbershop) }}" class="mt-2 inline-flex min-h-11 items-center text-barvelio-gold underline">Recargar semana</a></div>

        @if ($weekly['barbers'] === [])
            <section class="bh-surface p-8 text-center"><h2 class="font-semibold text-barvelio-ivory">Tu equipo todavía no tiene barberos activos</h2><p class="mt-2 text-sm text-barvelio-muted">Activa un barbero para configurar sus horarios semanales.</p><a class="weekly-button mt-5" href="{{ route('tenant.barbers.index', $barbershop) }}">Ver barberos</a></section>
        @elseif ($weekly['days'] === [])
            <section class="bh-surface p-8 text-center"><h2 class="font-semibold text-barvelio-ivory">Primero, define cuándo abre la barbería</h2><p class="mt-2 text-sm text-barvelio-muted">Los días del equipo aparecerán automáticamente según tus horarios de apertura.</p><a class="weekly-button mt-5" href="{{ route('tenant.business-hours.index', $barbershop) }}">Configurar apertura</a></section>
        @else
            <section aria-labelledby="availability-heading" class="space-y-4">
                <header class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                    <div><h2 id="availability-heading" class="text-lg font-semibold text-barvelio-ivory">Disponibilidad semanal</h2><p class="mt-1 text-sm text-barvelio-subtle">Toca un día para editarlo o aplicar el mismo horario a varios días.</p></div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="weekly-button" :disabled="saving || stale" data-slide-over-trigger x-on:click="$dispatch('form-slide-over-open', { id: 'availability-opening' })">Usar horario de apertura</button>
                        @if (count($weekly['barbers']) > 1)
                            <button type="button" class="weekly-button" :disabled="saving || stale" data-slide-over-trigger x-on:click="copyFrom = ''; copyTo = []; $dispatch('form-slide-over-open', { id: 'availability-copy' })">Copiar semana</button>
                        @endif
                    </div>
                </header>

                <div class="weekly-matrix hidden lg:block" tabindex="0" role="region" aria-label="Matriz semanal; desplázate para ver todos los días y barberos">
                    <table class="w-full border-separate border-spacing-0 text-left">
                        <caption class="sr-only">Disponibilidad recurrente de los barberos activos en los días de apertura</caption>
                        <thead><tr>
                            <th scope="col" class="weekly-barber-heading">Barbero <span class="mt-1 block text-xs font-normal text-barvelio-subtle">Semana recurrente</span></th>
                            @foreach ($weekly['days'] as $day)
                                <th scope="col" class="weekly-day-heading"><span>{{ $day['label'] }}</span><span class="mt-1 block whitespace-nowrap text-xs font-normal tabular-nums text-barvelio-subtle">{{ $day['opens_at'] }} – {{ $day['closes_at'] }}</span></th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                            @foreach ($weekly['barbers'] as $barberIndex => $barber)
                                <tr>
                                    <th scope="row" class="weekly-barber">
                                        <div class="flex items-center gap-3"><span class="bh-user-avatar" aria-hidden="true">{{ $barber['initials'] }}</span><div class="min-w-0"><span class="block break-words text-sm font-semibold text-barvelio-ivory">{{ $barber['name'] }}</span><span class="mt-1 block text-xs font-normal text-barvelio-subtle"><span x-text="hours(barbers[{{ $barberIndex }}])"></span> h · <span x-text="workdays(barbers[{{ $barberIndex }}])"></span> días</span></div></div>
                                    </th>
                                    @foreach ($weekly['days'] as $dayIndex => $day)
                                        <td class="weekly-day"><x-weekly-availability-cell :barber-index="$barberIndex" :day-index="$dayIndex" :barber-name="$barber['name']" :day-label="$day['label']" /></td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="space-y-4 lg:hidden" aria-label="Horarios por barbero">
                    @foreach ($weekly['barbers'] as $barberIndex => $barber)
                        <section class="bh-surface overflow-hidden" aria-labelledby="weekly-barber-{{ $barber['id'] }}">
                            <header class="flex items-center gap-3 border-b border-barvelio-border p-4"><span class="bh-user-avatar" aria-hidden="true">{{ $barber['initials'] }}</span><div class="min-w-0 flex-1"><h3 id="weekly-barber-{{ $barber['id'] }}" class="break-words font-semibold text-barvelio-ivory">{{ $barber['name'] }}</h3><p class="mt-1 text-xs text-barvelio-subtle"><span x-text="workdays(barbers[{{ $barberIndex }}])"></span> días de trabajo</p></div><p class="shrink-0 font-semibold tabular-nums text-barvelio-gold"><span x-text="hours(barbers[{{ $barberIndex }}])"></span> <span class="text-xs font-normal">h / sem.</span></p></header>
                            <dl class="divide-y divide-barvelio-border px-4">
                                @foreach ($weekly['days'] as $dayIndex => $day)
                                    <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)] items-center gap-3 py-3"><dt class="text-sm text-barvelio-ivory">{{ $day['label'] }}<span class="mt-1 block text-xs tabular-nums text-barvelio-subtle">{{ $day['opens_at'] }} – {{ $day['closes_at'] }}</span></dt><dd><x-weekly-availability-cell :barber-index="$barberIndex" :day-index="$dayIndex" :barber-name="$barber['name']" :day-label="$day['label']" /></dd></div>
                                @endforeach
                            </dl>
                        </section>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-barvelio-muted" aria-label="Estados de disponibilidad">
                    <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-barvelio-gold" aria-hidden="true"></span>Disponible</span>
                    <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-barvelio-subtle" aria-hidden="true"></span>Día libre</span>
                    <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full border border-dashed border-barvelio-gold" aria-hidden="true"></span>Sin configurar</span>
                    <span>Los días cerrados no se muestran.</span>
                </div>
                <footer class="weekly-save-bar flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div aria-live="polite" class="text-sm"><p class="font-medium text-barvelio-ivory" x-text="dirty ? changedCount + (changedCount === 1 ? ' cambio sin guardar' : ' cambios sin guardar') : 'Sin cambios pendientes'"></p><p class="mt-1 text-xs text-barvelio-muted" x-text="pending ? pending + (pending === 1 ? ' día sin configurar. Complétalo para guardar.' : ' días sin configurar. Complétalos para guardar.') : (invalid ? 'Revisa los horarios fuera de apertura antes de guardar.' : 'La semana se aplica a la agenda y a las reservas públicas.')"></p></div>
                    <button type="button" class="weekly-button weekly-button--primary shrink-0" disabled :disabled="!canSave" data-slide-over-trigger x-on:click="save()" x-text="saving ? 'Guardando…' : 'Guardar cambios'">Guardar cambios</button>
                </footer>
            </section>
        @endif

        <x-form-slide-over id="availability-editor" title="Editar horario" description="Aplica un horario o un día libre. Los cambios se guardan al confirmar la semana.">
            <template x-if="editingBarber"><div class="space-y-6">
                <p class="font-semibold text-barvelio-gold" x-text="editingBarber.name"></p>
                <fieldset><legend class="mb-3 text-sm font-medium text-barvelio-ivory">Días a editar</legend><div class="grid grid-cols-2 gap-2"><template x-for="day in days" :key="day.weekday"><label class="weekly-choice"><input type="checkbox" :value="day.weekday" x-model.number="targets"><span><span class="block text-sm" x-text="day.label"></span><span class="block text-xs text-barvelio-subtle" x-text="day.opens_at + ' – ' + day.closes_at"></span></span></label></template></div><button type="button" class="mt-3 min-h-11 text-sm text-barvelio-gold underline-offset-4 hover:underline" x-on:click="targets = days.map(day => day.weekday)">Seleccionar todos los días</button></fieldset>
                <fieldset><legend class="mb-3 text-sm font-medium text-barvelio-ivory">Disponibilidad</legend><div class="grid grid-cols-2 gap-2"><label class="weekly-choice"><input type="radio" value="available" x-model="draft.status"><span>Disponible</span></label><label class="weekly-choice"><input type="radio" value="off" x-model="draft.status"><span>Día libre</span></label></div></fieldset>
                <div x-show="draft.status === 'available'" class="grid grid-cols-2 gap-3"><label class="text-sm text-barvelio-muted" for="weekly-start">Entrada<input id="weekly-start" type="time" step="60" class="weekly-input mt-2" x-model="draft.starts_at"></label><label class="text-sm text-barvelio-muted" for="weekly-end">Salida<input id="weekly-end" type="time" step="60" class="weekly-input mt-2" x-model="draft.ends_at"></label></div>
                <p x-show="editorError" role="alert" class="text-sm text-barvelio-gold" x-text="editorError"></p>
            </div></template>
            <x-slot:footer><button type="button" class="weekly-button" x-on:click="hidePanel()">Volver</button><button type="button" class="weekly-button weekly-button--primary" :disabled="saving || stale" x-on:click="if (applyDraft()) hidePanel()">Aplicar a los días seleccionados</button></x-slot:footer>
        </x-form-slide-over>

        <x-form-slide-over id="availability-opening" title="Usar horario de apertura" description="Cada día tomará su propio horario de apertura y cierre.">
            <p class="text-sm leading-6 text-barvelio-muted">Se reemplazarán los horarios y días libres de todos los barberos activos. Podrás ajustarlos antes de guardar la semana.</p>
            <x-slot:footer><button type="button" class="weekly-button" x-on:click="hidePanel()">Volver</button><button type="button" class="weekly-button weekly-button--primary" :disabled="saving || stale" x-on:click="applyOpening(); hidePanel()">Aplicar a todo el equipo</button></x-slot:footer>
        </x-form-slide-over>

        <x-form-slide-over id="availability-copy" title="Copiar semana" description="Copia los horarios y días libres de un barbero a otros integrantes del equipo.">
            <div class="space-y-6"><label for="weekly-copy-source" class="block text-sm text-barvelio-muted">Copiar de<select id="weekly-copy-source" class="weekly-input mt-2" x-model="copyFrom" x-on:change="copyTo = []"><option value="">Selecciona un barbero</option><template x-for="barber in barbers" :key="barber.id"><option :value="barber.id" x-text="barber.name"></option></template></select></label><fieldset><legend class="mb-3 text-sm text-barvelio-muted">Aplicar a</legend><div class="space-y-2"><template x-for="barber in barbers.filter(item => item.id !== Number(copyFrom))" :key="barber.id"><label class="weekly-choice"><input type="checkbox" :value="String(barber.id)" x-model="copyTo"><span x-text="barber.name"></span></label></template></div></fieldset><p class="text-sm text-barvelio-gold" role="alert" x-show="error" x-text="error"></p></div>
            <x-slot:footer><button type="button" class="weekly-button" x-on:click="hidePanel()">Volver</button><button type="button" class="weekly-button weekly-button--primary" :disabled="saving || stale || !copyFrom || !copyTo.length" x-on:click="if (copyWeek()) hidePanel()">Copiar horarios</button></x-slot:footer>
        </x-form-slide-over>

        <x-form-slide-over id="availability-conflicts" title="Hay citas fuera del nuevo horario" description="Revisa estas citas antes de confirmar. Ninguna se cancelará ni se reprogramará automáticamente.">
            <p class="mb-4 text-sm text-barvelio-muted">Si guardas, estas citas se conservarán y deberás coordinarlas desde la agenda.</p>
            <ul class="divide-y divide-barvelio-border"><template x-for="appointment in conflicts" :key="appointment.id"><li class="py-4"><p class="text-sm font-semibold text-barvelio-ivory" x-text="appointment.barber + ' · ' + appointment.date"></p><p class="mt-1 text-sm tabular-nums text-barvelio-gold" x-text="appointment.starts_at + ' – ' + appointment.ends_at"></p><p class="mt-1 text-sm text-barvelio-muted" x-text="appointment.customer"></p></li></template></ul>
            <p role="alert" x-show="error" class="mt-4 text-sm text-barvelio-gold" x-text="error"></p>
            <x-slot:footer><button type="button" class="weekly-button" :disabled="saving" x-on:click="hidePanel()">Volver a revisar</button><button type="button" class="weekly-button weekly-button--primary" :disabled="!canSave || !confirmation" x-on:click="save(true)" x-text="saving ? 'Guardando…' : 'Guardar y conservar las citas'">Guardar y conservar las citas</button></x-slot:footer>
        </x-form-slide-over>
    </div>
</x-tenant-layout>
