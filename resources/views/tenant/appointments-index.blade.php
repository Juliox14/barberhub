<x-tenant-layout :barbershop="$barbershop" :role-label="$roleLabel" active-page="appointments" :can-manage-members="$canManageMembers">
    <div class="agenda" x-data="operationalAgenda(@js($agenda), @js(route('tenant.appointments.index', $barbershop)))" x-bind:style="{ '--agenda-minute': pixelOffset(1) + 'px' }" x-on:keydown.escape.window="dragging = null; if (filtersOpen) closeFilters()">
        <header class="agenda-header">
            <div class="agenda-heading">
                <h1 class="text-2xl font-semibold tracking-tight text-barvelio-ivory">Agenda</h1>
                <p class="mt-1 text-xs text-barvelio-subtle">Tu jornada, de un vistazo.</p>
            </div>
            <section aria-label="Resumen del día seleccionado" class="agenda-metrics">
                <div class="agenda-metric"><strong x-text="data.metrics.total">{{ $agenda['metrics']['total'] }}</strong><span>Citas del día</span></div>
                <div class="agenda-metric"><strong x-text="data.metrics.completed">{{ $agenda['metrics']['completed'] }}</strong><span>Completadas</span></div>
                <div class="agenda-metric">
                    <strong x-text="data.metrics.occupancy + '%'">{{ $agenda['metrics']['occupancy'] }}%</strong>
                    <span class="agenda-metric__help" x-data="{ helpOpen: false }" x-on:mouseenter="helpOpen = true" x-on:mouseleave="if (!$el.matches(':focus')) helpOpen = false" x-on:focus="helpOpen = true" x-on:blur="helpOpen = false" x-on:keydown.escape.stop="helpOpen = false" tabindex="0" aria-describedby="agenda-occupancy-help">Ocupación<span id="agenda-occupancy-help" class="agenda-metric__tooltip" role="tooltip" x-show="helpOpen" x-cloak>Tiempo de citas programadas y completadas dentro de la disponibilidad del día. No cambia con los filtros de servicio o estado.</span></span>
                </div>
            </section>
            @if ($canCreateAppointments)
                <button type="button" class="agenda-control agenda-primary" data-slide-over-trigger x-on:click="createAt()">Crear cita</button>
            @endif
        </header>

        <section class="agenda-surface" aria-label="Agenda de citas">
            <div class="agenda-toolbar">
                <div class="agenda-toolbar__navigation">
                    <button type="button" class="agenda-control px-2" aria-label="Periodo anterior" x-on:click="navigate(-1)"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg></button>
                    <button type="button" class="agenda-control" x-on:click="date = data.today; load()">Hoy</button>
                    <button type="button" class="agenda-control px-2" aria-label="Periodo siguiente" x-on:click="navigate(1)"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m10 6 6 6-6 6"/></svg></button>
                    <label class="agenda-date-control" title="Seleccionar fecha">
                        <img class="agenda-date-control__icon" src="{{ asset('images/icons/dashboard-calendar.png') }}" width="20" height="20" alt="" aria-hidden="true">
                        <span aria-hidden="true" x-text="toolbarDate"></span>
                        <span class="sr-only">Seleccionar fecha de la agenda</span>
                        <input id="agenda-date" class="agenda-date-native" type="date" x-model="date" x-on:click="$el.showPicker?.()" x-on:change="date = $el.value || data.date; load()" value="{{ $date }}" required>
                    </label>
                </div>
                <div class="agenda-toolbar__controls">
                    <div class="agenda-segments" role="group" aria-label="Vista de agenda">
                        <button type="button" x-bind:aria-pressed="view === 'day'" x-on:click="changeView('day')">Día</button>
                        <button type="button" x-bind:aria-pressed="view === 'week'" x-on:click="changeView('week')">Semana</button>
                        <button type="button" x-bind:aria-pressed="view === 'list'" x-on:click="changeView('list')">Lista</button>
                    </div>
                    <div class="agenda-filter-anchor" x-on:click.outside="filtersOpen = false" x-on:focusout="if (!$el.contains($event.relatedTarget)) filtersOpen = false">
                        <button type="button" class="agenda-control" x-ref="filterTrigger" x-bind:aria-expanded="filtersOpen" aria-controls="agenda-filters" x-on:click="toggleFilters()">Filtros<span class="agenda-filter-count" x-show="activeFilterCount" x-cloak x-text="activeFilterCount" x-bind:aria-label="activeFilterCount + ' filtros activos'"></span></button>
                        <div id="agenda-filters" class="agenda-filter-popover" x-show="filtersOpen" x-cloak x-ref="filtersPanel" role="region" aria-label="Filtros de la agenda">
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="text-sm font-semibold">Filtros</h2>
                                <button type="button" class="text-xs text-barvelio-muted underline underline-offset-4" x-show="filtered" x-on:click="clearFilters()">Limpiar filtros</button>
                            </div>
                            @if ($canManageAppointments)
                                <label>Barbero
                                    <select class="agenda-control" x-model="filters.barber_id" x-on:change="load()">
                                        <option value="">Todos los barberos</option>
                                        <template x-for="barberOption in data.barbers" :key="barberOption.id"><option x-bind:value="barberOption.id" x-text="barberOption.name"></option></template>
                                    </select>
                                </label>
                            @endif
                            <label>Servicio
                                <select class="agenda-control" x-model="filters.service_id" x-on:change="load()">
                                    <option value="">Todos los servicios</option>
                                    <template x-for="serviceOption in data.services" :key="serviceOption.id"><option x-bind:value="serviceOption.id" x-text="serviceOption.name"></option></template>
                                </select>
                            </label>
                            <label>Estado
                                <select class="agenda-control" x-model="filters.status" x-on:change="load()">
                                    <option value="">Todos los estados</option>
                                    <option value="scheduled">Programada</option><option value="completed">Completada</option><option value="cancelled">Cancelada</option><option value="no_show">No asistió</option>
                                </select>
                            </label>
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-xs text-barvelio-subtle">Los cambios se aplican al seleccionar.</p>
                                <button type="button" class="agenda-control" x-on:click="closeFilters()">Listo</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="agenda-legend" x-show="view === 'day'" aria-label="Leyenda del calendario">
                <span><i class="agenda-legend__swatch" aria-hidden="true"></i>Disponible</span>
                <span><i class="agenda-legend__swatch agenda-legend__swatch--off" aria-hidden="true"></i>No disponible</span>
                <span x-show="showNow"><i class="agenda-legend__swatch agenda-legend__swatch--now" aria-hidden="true"></i>Hora actual</span>
                <span class="ml-auto hidden sm:inline" title="También puedes abrir una cita para cambiar su horario desde los detalles.">Arrastra una cita para reprogramar</span>
            </div>
            <div class="agenda-scroll" x-ref="calendar" x-bind:aria-busy="loading" aria-label="Calendario de citas" tabindex="0">
                <div class="agenda-skeleton" x-show="loading" x-cloak aria-label="Cargando agenda" role="status"><span></span><span></span><span></span><span></span></div>
                <div class="agenda-workspace" x-bind:data-single="singleBarberDay" x-bind:data-summary-open="summaryOpen">
                    <div class="agenda-main">
                        <p class="px-4 py-3 text-sm text-barvelio-muted" x-show="!data.appointments.length" x-text="filtered ? 'Sin resultados para los filtros seleccionados. La disponibilidad sigue visible.' : 'No hay citas programadas. La disponibilidad del calendario sigue visible.'"></p>
                        <p class="px-4 py-3 text-sm text-barvelio-muted" x-show="!visibleBarbers.length">No hay barberos activos disponibles para esta selección.</p>
                        <div class="flex flex-wrap items-center gap-3 border-b border-barvelio-border px-4 py-3 text-sm text-barvelio-muted" x-show="view === 'day' && unplacedAppointments.length" x-cloak>
                            <p><span x-text="unplacedAppointments.length"></span> citas asignadas a barberos inactivos. No se muestran como columnas disponibles.</p>
                            <button type="button" class="underline underline-offset-4" x-on:click="changeView('list')">Gestionar en Lista</button>
                        </div>

                        <p class="agenda-filter-scope" x-show="view === 'day' && activeFilterCount" x-cloak>Los recuentos siguen los filtros. Ocupación de jornada: métricas completas; por barbero: citas programadas.</p>
                        <div x-show="view === 'day' && visibleBarbers.length" class="agenda-grid" x-bind:style="{ '--agenda-columns': visibleBarbers.length }">
                            <div class="agenda-grid__header agenda-grid__corner">Hora</div>
                            <template x-for="barberColumn in visibleBarbers" :key="barberColumn.id">
                                <div class="agenda-grid__header agenda-grid__barber" x-bind:title="barberDaySummary(barberColumn) + ' · Ocupación programada: ' + barberMetrics(selectedDay, barberColumn.id).occupancy + '% de la ventana efectiva, según citas programadas activas'">
                                    <div class="agenda-grid__barber-person">
                                        <template x-if="barberColumn.avatar"><img x-bind:src="barberColumn.avatar" alt="" class="h-8 w-8 rounded-full object-cover"></template>
                                        <template x-if="!barberColumn.avatar"><span class="bh-user-avatar" aria-hidden="true" x-text="barberColumn.name.slice(0, 1)"></span></template>
                                        <div class="min-w-0"><span class="block truncate" x-text="barberColumn.name"></span></div>
                                    </div>
                                    <span class="agenda-grid__barber-summary" x-text="barberDaySummary(barberColumn)"></span>
                                    <div class="agenda-grid__barber-occupancy" x-bind:aria-label="'Ocupación programada: ' + barberMetrics(selectedDay, barberColumn.id).occupancy + '% de la ventana efectiva'">
                                        <strong x-text="barberMetrics(selectedDay, barberColumn.id).occupancy + '%'">0%</strong><span>Ocup. programada</span>
                                    </div>
                                    <progress class="agenda-grid__barber-progress" max="100" x-bind:value="barberMetrics(selectedDay, barberColumn.id).occupancy" x-bind:aria-label="'Citas programadas dentro del horario efectivo de ' + barberColumn.name"></progress>
                                </div>
                            </template>
                            <div class="agenda-grid__times" x-bind:style="{ height: calendarHeight + 'px' }">
                                <template x-for="hour in hours" :key="hour"><time class="agenda-grid__time" x-bind:style="{ top: pixelOffset(hour - firstMinute) + 'px' }" x-text="time(hour)"></time></template>
                            </div>
                            <template x-for="barberColumn in visibleBarbers" :key="barberColumn.id">
                                <div class="agenda-grid__column" x-bind:style="{ height: calendarHeight + 'px' }">
                                    <template x-for="minute in slots" :key="minute">
                                        <button type="button" class="agenda-grid__slot" x-bind:data-boundary="minute % 60 === 0 ? 'hour' : minute % 30 === 0 ? 'half' : 'quarter'" x-bind:data-working="working(data.days[0], barberColumn.id, minute)" x-bind:data-droppable="dragging && available(data.days[0], barberColumn.id, minute, dragging)" x-bind:disabled="!data.permissions.create || (!dragging && !available(data.days[0], barberColumn.id, minute)) || saving" x-bind:aria-label="time(minute) + ' · ' + barberColumn.name + (available(data.days[0], barberColumn.id, minute) ? ' · Crear cita' : ' · No disponible')" x-bind:title="time(minute) + (working(data.days[0], barberColumn.id, minute) ? ' · Horario laboral' : ' · No laboral / barbero no disponible')" data-slide-over-trigger x-on:click="createAt(data.days[0], barberColumn.id, minute)" x-on:dragover.prevent x-on:drop="drop($event, data.days[0], barberColumn.id, minute)"><span class="agenda-slot-hint" aria-hidden="true">+ Crear cita</span></button>
                                    </template>
                                    <template x-for="item in appointmentsFor(date, barberColumn.id)" :key="item.id">
                                        <button type="button" class="agenda-block" x-bind:data-status="item.status" x-bind:data-compact="item.duration_minutes < 30" x-bind:data-roomy="item.duration_minutes >= 45" x-bind:data-selected="selectedId === item.id" x-bind:data-dragging="dragging === item.id" x-bind:style="style(item)" x-bind:draggable="item.can_reschedule && !saving" x-on:dragstart="startDrag($event, item)" x-on:dragend="dragging = null" x-bind:aria-label="appointmentLabel(item)" x-bind:title="appointmentLabel(item)" data-slide-over-trigger x-on:click="open(item)">
                                            <span class="agenda-block__meta" x-show="item.duration_minutes >= 30">
                                                <span class="agenda-block__time" x-text="time(item.start) + '–' + time(item.end)"></span>
                                                <span class="agenda-block__state"><span class="agenda-block__state-label" x-text="item.status_label"></span></span>
                                            </span>
                                            <span class="agenda-block__customer" x-text="item.customer_name"></span>
                                            <span class="agenda-block__service" x-show="item.duration_minutes >= 45" x-text="item.service_name + ' · ' + item.duration_minutes + ' min'"></span>
                                        </button>
                                    </template>
                                    <div class="agenda-now" x-show="showNow" x-bind:style="{ top: pixelOffset(nowMinute - firstMinute) + 'px' }" aria-hidden="true"></div>
                                </div>
                            </template>
                        </div>

                        <div x-show="view === 'week'" x-cloak class="agenda-week">
                            <template x-for="day in data.days" :key="day.date">
                                <section class="agenda-week__day" x-bind:aria-label="dateLabel(day.date)">
                                    <h2 class="text-sm font-semibold" x-text="dateLabel(day.date, { weekday: 'short', day: 'numeric', month: 'short' })"></h2>
                                    <p class="mt-1 text-xs text-barvelio-subtle" x-text="day.closed ? 'Cerrado' : time(day.opens_at) + '–' + time(day.closes_at)"></p>
                                    <template x-for="item in appointmentsFor(day.date)" :key="item.id">
                                        <button type="button" class="agenda-block" x-bind:data-status="item.status" x-bind:data-selected="selectedId === item.id" x-bind:aria-label="appointmentLabel(item)" x-bind:title="appointmentLabel(item)" data-slide-over-trigger x-on:click="open(item)">
                                            <span class="font-semibold" x-text="item.customer_name"></span><span class="tabular-nums text-barvelio-muted" x-text="time(item.start) + '–' + time(item.end)"></span><span x-text="item.service_name"></span><span x-text="item.barber_name"></span><span x-text="item.status_label"></span>
                                        </button>
                                    </template>
                                    <p class="mt-4 text-xs text-barvelio-subtle" x-show="!appointmentsFor(day.date).length">Sin citas</p>
                                    <button type="button" class="agenda-control mt-4 w-full" x-show="!day.closed && data.permissions.create" data-slide-over-trigger x-on:click="date = day.date; changeView('day')">Ver disponibilidad</button>
                                </section>
                            </template>
                        </div>

                        <div x-show="view === 'list'" x-cloak>
                            <div class="flex flex-wrap items-center gap-2 border-b border-barvelio-border px-4 py-2 text-xs text-barvelio-muted" role="group" aria-label="Ordenar lista de citas">
                                <span>Ordenar por:</span>
                                <x-sortable-grid-heading column="time" label="Hora" :sort="$sortState['sort']" :direction="$sortState['direction']" class="inline-flex min-h-9 items-center px-2" x-on:click.prevent="sortBy('time')" />
                                <x-sortable-grid-heading column="customer" label="Cliente" :sort="$sortState['sort']" :direction="$sortState['direction']" class="inline-flex min-h-9 items-center px-2" x-on:click.prevent="sortBy('customer')" />
                                <x-sortable-grid-heading column="service" label="Servicio" :sort="$sortState['sort']" :direction="$sortState['direction']" class="inline-flex min-h-9 items-center px-2" x-on:click.prevent="sortBy('service')" />
                                <x-sortable-grid-heading column="barber" label="Barbero" :sort="$sortState['sort']" :direction="$sortState['direction']" class="inline-flex min-h-9 items-center px-2" x-on:click.prevent="sortBy('barber')" />
                                <span x-text="direction === 'asc' ? 'Ascendente' : 'Descendente'"></span>
                            </div>
                            <template x-for="item in data.appointments" :key="item.id">
                                <button type="button" class="agenda-list-row" x-bind:data-selected="selectedId === item.id" x-bind:aria-label="appointmentLabel(item) + ' · Ver detalles y acciones'" data-slide-over-trigger x-on:click="open(item)">
                                    <span class="tabular-nums"><strong class="block" x-text="time(item.start)"></strong><span class="text-xs text-barvelio-subtle" x-text="time(item.end)"></span></span>
                                    <span class="min-w-0"><strong class="block truncate" x-text="item.customer_name"></strong><span class="mt-1 block truncate text-barvelio-subtle" x-text="item.service_name"></span></span>
                                    <span class="agenda-list-barber text-barvelio-muted" x-text="item.barber_name"></span><span class="agenda-list-duration text-xs text-barvelio-subtle" x-text="item.duration_minutes + ' min'"></span>
                                    <span class="agenda-status" x-bind:data-status="item.status" x-text="item.status_label"></span><span class="agenda-list-more" aria-hidden="true"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/></svg></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <aside class="agenda-summary" x-show="singleBarberDay" x-cloak x-bind:data-collapsed="!summaryOpen" aria-label="Resumen de la jornada">
                        <button class="agenda-summary__reopen" x-ref="summaryReopen" type="button" x-show="!summaryOpen" x-cloak aria-label="Mostrar resumen Tu jornada" aria-controls="agenda-summary-content" x-bind:aria-expanded="summaryOpen" x-on:click="toggleSummary()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg></button>
                        <div id="agenda-summary-content" x-show="summaryOpen" x-cloak>
                        <section class="agenda-summary__section agenda-summary__intro">
                            <div class="agenda-summary__heading"><h2>Tu jornada</h2><button class="agenda-summary__collapse" x-ref="summaryCollapse" type="button" aria-label="Contraer resumen Tu jornada" aria-controls="agenda-summary-content" aria-expanded="true" x-on:click="toggleSummary()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg></button></div>
                            <p class="agenda-summary__barber" x-text="visibleBarbers[0]?.name"></p>
                            <p class="agenda-summary__hours tabular-nums" x-text="dayWindow ? time(dayWindow.start) + '–' + time(dayWindow.end) : 'Sin disponibilidad en esta fecha'"></p>
                        </section>
                        <section class="agenda-summary__section" aria-label="Ocupación de la jornada">
                            <div class="agenda-summary__occupancy"><h2>Ocupación</h2><strong x-text="data.metrics.occupancy + '%'"></strong></div>
                            <progress max="100" x-bind:value="data.metrics.occupancy" aria-label="Porcentaje de ocupación"></progress>
                            <p class="agenda-summary__filter-note" x-show="filters.service_id || filters.status" x-cloak>La ocupación no cambia con filtros de servicio o estado.</p>
                            <div class="agenda-summary__time-pair">
                                <div><span>Tiempo ocupado</span><strong x-text="durationLabel(data.metrics.occupied_minutes)"></strong></div>
                                <div><span>Tiempo libre</span><strong x-text="durationLabel(Math.max(0, data.metrics.available_minutes - data.metrics.occupied_minutes))"></strong></div>
                            </div>
                        </section>
                        <section class="agenda-summary__section agenda-summary__next-section">
                            <h2>Próxima cita</h2>
                            <template x-if="nextAppointment">
                                <button type="button" class="agenda-summary__next" x-bind:aria-label="appointmentLabel(nextAppointment) + ' · Ver detalles'" data-slide-over-trigger x-on:click="open(nextAppointment)">
                                    <strong x-text="nextAppointment.customer_name"></strong>
                                    <span class="tabular-nums" x-text="time(nextAppointment.start) + '–' + time(nextAppointment.end)"></span>
                                    <span x-text="nextAppointment.service_name"></span>
                                </button>
                            </template>
                            <p class="agenda-summary__empty" x-show="!nextAppointment" x-text="filtered ? 'No hay próximas citas en esta selección.' : 'No hay próximas citas programadas.'"></p>
                        </section>
                        <section class="agenda-summary__section agenda-summary__statuses" aria-label="Citas por estado">
                            <h2>Citas del día</h2>
                            <p class="agenda-summary__filter-note" x-show="activeFilterCount" x-cloak>Distribución según los filtros actuales.</p>
                            <dl>
                                <div><dt><i data-status="scheduled" aria-hidden="true"></i>Programadas</dt><dd x-text="statusCounts(date, visibleBarbers[0]?.id).scheduled">0</dd></div>
                                <div><dt><i data-status="completed" aria-hidden="true"></i>Completadas</dt><dd x-text="statusCounts(date, visibleBarbers[0]?.id).completed">0</dd></div>
                                <div><dt><i data-status="cancelled" aria-hidden="true"></i>Canceladas</dt><dd x-text="statusCounts(date, visibleBarbers[0]?.id).cancelled">0</dd></div>
                                <div><dt><i data-status="no_show" aria-hidden="true"></i>No asistieron</dt><dd x-text="statusCounts(date, visibleBarbers[0]?.id).no_show">0</dd></div>
                            </dl>
                        </section>
                        </div>
                    </aside>
                </div>
            </div>
        </section>

        <div class="agenda-feedback" x-show="error || notice" x-cloak>
            <p x-show="error" x-text="error" role="alert" class="text-sm text-rose-200"></p>
            <p x-show="notice" x-text="notice" role="status" class="text-sm text-barvelio-ivory"></p>
            <div class="mt-2 flex justify-end gap-3"><button class="text-sm underline" type="button" x-show="error" x-on:click="error = ''; load()">Actualizar agenda</button><button class="text-sm underline" type="button" x-on:click="error = ''; notice = ''">Cerrar aviso</button></div>
        </div>

        <x-form-slide-over id="agenda-details" title="Detalles de la cita" description="Consulta los datos y gestiona esta cita sin salir de la agenda.">
            <template x-if="selected">
                <div class="space-y-6">
                    <div><h3 class="text-xl font-semibold text-barvelio-ivory" x-text="selected.customer_name"></h3><p class="mt-1 text-sm text-barvelio-muted" x-show="selected.customer_phone" x-text="selected.customer_phone"></p><p class="text-sm text-barvelio-muted" x-show="selected.customer_email" x-text="selected.customer_email"></p><span class="agenda-status mt-3" x-bind:data-status="selected.status" x-text="selected.status_label"></span></div>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-5 text-sm">
                        <div class="col-span-2"><dt class="text-barvelio-subtle">Servicio</dt><dd class="mt-1 text-barvelio-ivory" x-text="selected.service_name"></dd></div>
                        <div><dt class="text-barvelio-subtle">Barbero</dt><dd class="mt-1 text-barvelio-ivory" x-text="selected.barber_name"></dd></div><div><dt class="text-barvelio-subtle">Duración</dt><dd class="mt-1 text-barvelio-ivory" x-text="selected.duration_minutes + ' min'"></dd></div>
                        <div class="col-span-2"><dt class="text-barvelio-subtle">Fecha y horario</dt><dd class="mt-1 text-barvelio-ivory" x-text="dateLabel(selected.date) + ' · ' + time(selected.start) + '–' + time(selected.end)"></dd></div>
                        <div x-show="selected.price !== null"><dt class="text-barvelio-subtle">Precio</dt><dd class="mt-1 text-barvelio-ivory" x-text="selected.price"></dd></div>
                        <div class="col-span-2" x-show="selected.notes"><dt class="text-barvelio-subtle">Notas</dt><dd class="mt-1 whitespace-pre-wrap text-barvelio-ivory" x-text="selected.notes"></dd></div>
                    </dl>
                    <div class="flex flex-wrap gap-2" role="group" aria-label="Acciones de la cita">
                        <button type="button" class="agenda-control agenda-primary" x-show="selected.can_complete" x-bind:disabled="saving" x-on:click="action('complete')">Completar servicio</button>
                        <button type="button" class="agenda-control" x-show="selected.can_no_show" x-bind:disabled="saving" x-on:click="action('no_show')">Marcar como no asistió</button>
                        <button type="button" class="agenda-control text-rose-200" x-show="selected.can_cancel" x-bind:disabled="saving" x-on:click="action('cancel')">Cancelar cita</button>
                    </div>
                    <form class="space-y-3 border-t border-barvelio-border pt-5" x-show="selected.can_reschedule" x-on:submit.prevent="action('reschedule')">
                        <h3 class="font-semibold text-barvelio-ivory">Reprogramar</h3>
                        <p class="text-sm text-barvelio-subtle">Se conserva la duración real y se valida la disponibilidad antes de guardar.</p>
                        <label class="block text-sm text-barvelio-muted">Nuevo inicio<input class="agenda-control mt-1 block w-full" type="datetime-local" x-model="rescheduleStart" required step="900"></label>
                        <label class="block text-sm text-barvelio-muted" x-show="data.permissions.manage">Barbero<select class="agenda-control mt-1 block w-full" x-model="rescheduleBarber"><template x-for="barberOption in data.barbers" :key="barberOption.id"><option x-bind:value="barberOption.id" x-text="barberOption.name"></option></template></select></label>
                        <button type="submit" class="agenda-control" x-bind:disabled="saving" x-text="saving ? 'Guardando…' : 'Guardar horario'"></button>
                    </form>
                    <details x-show="selected.history?.length" class="border-t border-barvelio-border pt-5 text-sm">
                        <summary class="cursor-pointer font-semibold text-barvelio-muted">Historial recuperable</summary>
                        <p class="mt-2 text-barvelio-subtle">Solo se pueden recuperar fecha y estado registrados. El barbero, servicio y cliente no están guardados en este historial.</p>
                        <template x-for="entry in selected.history || []" :key="entry.id"><div class="mt-3 space-y-2"><h4 x-text="entry.label"></h4><dl class="space-y-2 text-xs"><div><dt class="text-barvelio-subtle">Valor anterior</dt><dd x-text="historyDate(entry.before_starts_at) + ' · ' + statusLabel(entry.before_status)"></dd></div><div><dt class="text-barvelio-subtle">Valor actual</dt><dd x-text="historyDate(entry.after_starts_at) + ' · ' + statusLabel(entry.after_status)"></dd></div></dl><a class="inline-block py-2 text-barvelio-gold-soft underline" x-bind:href="entry.url">Revisar y recuperar este cambio</a></div></template>
                    </details>
                </div>
            </template>
            <p x-show="!selected" class="text-sm text-barvelio-muted">Esta cita ya no está en la selección actual. Cierra el panel o ajusta los filtros.</p>
            <x-slot:footer>
                <button type="button" class="agenda-control" x-on:click="hidePanel()">Cerrar detalles</button>
            </x-slot:footer>
        </x-form-slide-over>

        @if ($canCreateAppointments)
            <x-form-slide-over id="create-appointment" title="Crear cita" description="El horario se valida según el servicio y la disponibilidad real del barbero." :open="request('create') === 'appointment' || old('form_context') === 'create-appointment'">
                <x-appointment-create-form :barbershop="$barbershop" :date="$date" :can-manage-appointments="$canManageAppointments" :barbers="$barbers" :services="$services" :customers="$customers" :selected-barber-id="$barber?->id" :agenda="true" />
                <x-slot:footer>
                    <button type="button" class="agenda-control" x-on:click="hidePanel()">Volver</button>
                    <button type="submit" form="appointment-create" class="agenda-control agenda-primary" x-bind:disabled="saving" x-text="saving ? 'Guardando…' : 'Crear cita'">Crear cita</button>
                </x-slot:footer>
            </x-form-slide-over>
        @endif
        <noscript><p class="rounded-lg border border-barvelio-border p-4 text-sm">La agenda interactiva requiere JavaScript. Activa JavaScript para consultar disponibilidad y gestionar citas.</p></noscript>
    </div>
</x-tenant-layout>
