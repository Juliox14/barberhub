<x-public-booking-layout :barbershop="$barbershop" :branding="$branding" title="Mi perfil">
    @php
        $initials = collect(preg_split('/\s+/u', trim($customer->name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        $remindersEnabled = (bool) ($preferences['customer_reminders']['enabled'] ?? false);
    @endphp
    <div class="bh-customer-profile" id="profile-content" data-customer-profile data-profile-url="{{ route('customer.profile.show', $barbershop) }}" @if ($errors->any()) data-open-dialog="preferences-dialog" @endif>
        <section class="bh-profile-hero" aria-labelledby="profile-heading">
            <div class="bh-profile-avatar" aria-hidden="true">{{ $initials }}</div>
            <div class="bh-profile-identity">
                <h1 id="profile-heading">{{ $customer->name }}</h1>
                <p>Cliente desde {{ $customer->created_at->timezone($barbershop->timezone)->locale('es')->translatedFormat('F \d\e Y') }}</p>
            </div>
            <dl class="bh-profile-stats" aria-label="Resumen de visitas">
                <div><dt>Visitas</dt><dd>{{ $visitCount }}</dd></div>
                <div><dt>Última visita</dt><dd>{{ $lastVisitAt ? $lastVisitAt->timezone($barbershop->timezone)->locale('es')->translatedFormat('j M Y') : 'Aún no' }}</dd></div>
            </dl>
        </section>

        @if (session('status'))
            <div class="bh-profile-alert" aria-label="Avisos del perfil">
                <x-ui.alert>{{ session('status') }}</x-ui.alert>
            </div>
        @endif

        <section class="bh-profile-next" aria-labelledby="next-appointment-heading">
            @if ($nextAppointment)
                <div class="bh-profile-next-copy">
                    <p class="bh-profile-next-label">Tu próxima cita</p>
                    <h2 id="next-appointment-heading">{{ $nextAppointment->service?->name ?? 'Cita en '.$barbershop->name }}</h2>
                    <p>{{ $nextAppointment->starts_at->timezone($barbershop->timezone)->locale('es')->translatedFormat('l j \d\e F · g:i a') }}
                        @if ($nextAppointment->barber?->display_name)
                            <span aria-hidden="true">·</span> {{ $nextAppointment->barber->display_name }}
                        @endif
                    </p>
                </div>
                <a class="bh-public-button bh-profile-next-action" href="{{ route('public.booking.create', $barbershop) }}">Reservar otra cita</a>
            @elseif ($visitCount > 0)
                <div class="bh-profile-next-copy">
                    <p class="bh-profile-next-label">Nos alegra verte de nuevo</p>
                    <h2 id="next-appointment-heading">¿Listo para tu próximo corte?</h2>
                    <p>Elige un horario y vuelve a tu barbería favorita.</p>
                </div>
                <a class="bh-public-button bh-profile-next-action" href="{{ route('public.booking.create', $barbershop) }}">Reservar de nuevo</a>
            @else
                <div class="bh-profile-next-copy">
                    <p class="bh-profile-next-label">Tu primera visita</p>
                    <h2 id="next-appointment-heading">Tu próxima cita empieza aquí</h2>
                    <p>Encuentra el servicio y horario que mejor te venga.</p>
                </div>
                <a class="bh-public-button bh-profile-next-action" href="{{ route('public.booking.create', $barbershop) }}">Reservar primera cita</a>
            @endif
        </section>

        <div class="bh-profile-content">
            <section class="bh-public-panel bh-profile-section bh-profile-upcoming" id="upcoming-appointments" aria-labelledby="upcoming-appointments-heading">
                <header class="bh-profile-section-heading">
                    <h2 id="upcoming-appointments-heading">Próximas citas</h2>
                    <span>{{ $upcomingAppointments->count() }} {{ \Illuminate\Support\Str::plural('cita', $upcomingAppointments->count()) }}</span>
                </header>
                @if (! $managementAvailable)
                    <p class="bh-profile-management-notice" data-management-unavailable>La gestión de citas no está disponible ahora. Puedes consultar tu historial y volver a intentarlo más tarde.</p>
                @endif
                @forelse ($upcomingAppointments as $upcomingAppointment)
                    <article class="bh-profile-upcoming-item">
                        <div class="bh-profile-visit-date" aria-label="{{ $upcomingAppointment->starts_at->timezone($barbershop->timezone)->locale('es')->translatedFormat('j \d\e F \d\e Y') }}">
                            <strong>{{ $upcomingAppointment->starts_at->timezone($barbershop->timezone)->format('j') }}</strong>
                            <span>{{ $upcomingAppointment->starts_at->timezone($barbershop->timezone)->locale('es')->translatedFormat('M') }}</span>
                        </div>
                        <div class="bh-profile-visit-main">
                            <span class="bh-profile-visit-title">{{ $upcomingAppointment->service?->name ?? 'Servicio' }} <span class="bh-profile-status">Programada</span></span>
                            <span class="bh-profile-visit-meta">
                                {{ $upcomingAppointment->starts_at->timezone($barbershop->timezone)->locale('es')->translatedFormat('l j \d\e F \d\e Y · g:i a') }}
                                <span aria-hidden="true">·</span> {{ $upcomingAppointment->barber?->display_name ?? 'Profesional' }}
                            </span>
                        </div>
                        @if (in_array($upcomingAppointment->getKey(), $manageableUpcomingAppointmentIds, true))
                            <div class="bh-profile-upcoming-actions">
                                <a class="bh-profile-action" href="{{ \App\Support\PublicBookingManagement::url($barbershop, $upcomingAppointment) }}">Reagendar</a>
                                <button class="bh-profile-action" type="button" data-dialog-open="cancel-appointment-{{ $upcomingAppointment->getKey() }}" aria-controls="cancel-appointment-{{ $upcomingAppointment->getKey() }}">Cancelar</button>
                            </div>
                            <dialog class="bh-profile-dialog bh-profile-cancel-dialog" id="cancel-appointment-{{ $upcomingAppointment->getKey() }}" aria-labelledby="cancel-appointment-heading-{{ $upcomingAppointment->getKey() }}" data-profile-dialog>
                                <div class="bh-profile-dialog-header">
                                    <div><p class="bh-profile-dialog-label">{{ $barbershop->name }}</p><h2 id="cancel-appointment-heading-{{ $upcomingAppointment->getKey() }}">¿Cancelar esta cita?</h2></div>
                                    <button class="bh-profile-dialog-close" type="button" data-dialog-close aria-label="Cerrar confirmación"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"/></svg></button>
                                </div>
                                <p class="bh-profile-cancel-copy">{{ $upcomingAppointment->service?->name ?? 'Tu cita' }} · {{ $upcomingAppointment->starts_at->timezone($barbershop->timezone)->locale('es')->translatedFormat('l j \d\e F \d\e Y · g:i a') }}</p>
                                <form method="POST" action="{{ \Illuminate\Support\Facades\URL::signedRoute('public.booking.management.cancel', [$barbershop, $upcomingAppointment]) }}" data-upcoming-cancel-form>
                                    @csrf
                                    <p class="bh-profile-cancel-status" role="status" aria-live="polite" data-cancel-status></p>
                                    <div class="bh-profile-dialog-actions">
                                        <button class="bh-public-button bh-public-button--secondary" type="button" data-dialog-close>Conservar cita</button>
                                        <button class="bh-public-button bh-profile-cancel-confirm" type="submit" data-cancel-submit>Confirmar cancelación</button>
                                    </div>
                                </form>
                            </dialog>
                        @elseif ($managementAvailable)
                            <p class="bh-profile-management-notice">Los cambios requieren al menos 12 horas de anticipación.</p>
                        @endif
                    </article>
                @empty
                    <p class="bh-profile-empty">No tienes citas próximas. Cuando reserves una, aparecerá aquí.</p>
                    <a class="bh-profile-action" href="{{ route('public.booking.create', $barbershop) }}">Reservar una cita</a>
                @endforelse
            </section>

            <section class="bh-public-panel bh-profile-section" aria-labelledby="history-heading">
                <header class="bh-profile-section-heading">
                    <h2 id="history-heading">Tus visitas</h2>
                    <span>{{ $visitCount }} {{ \Illuminate\Support\Str::plural('visita', $visitCount) }} completadas</span>
                </header>
                @forelse ($appointments as $appointment)
                    <article class="bh-profile-visit">
                        <div class="bh-profile-visit-date" aria-label="{{ $appointment->starts_at->timezone($barbershop->timezone)->locale('es')->translatedFormat('j \d\e F \d\e Y') }}">
                            <strong>{{ $appointment->starts_at->timezone($barbershop->timezone)->format('j') }}</strong>
                            <span>{{ $appointment->starts_at->timezone($barbershop->timezone)->locale('es')->translatedFormat('M') }}</span>
                        </div>
                        <div class="bh-profile-visit-main">
                            <span class="bh-profile-visit-title"><span class="bh-profile-completed">Completada</span>{{ $appointment->service?->name ?? 'Servicio' }}</span>
                            <span class="bh-profile-visit-meta">
                                {{ $appointment->starts_at->timezone($barbershop->timezone)->locale('es')->translatedFormat('j \d\e F \d\e Y · g:i a') }}
                                <span aria-hidden="true">·</span> {{ $appointment->barber?->display_name ?? 'Profesional' }}
                            </span>
                        </div>
                        @if (in_array($appointment->service_id, $activeServiceIds, true))
                            <a class="bh-profile-action" href="{{ route('public.booking.create', ['barbershop' => $barbershop, 'service_id' => $appointment->service_id, ...((in_array($appointment->barber_id, $activeBarberIds, true)) ? ['barber_id' => $appointment->barber_id] : [])]) }}">Reservar de nuevo</a>
                        @endif
                    </article>
                @empty
                    <p class="bh-profile-empty">Cuando completes tu primera cita, aparecerá aquí.</p>
                @endforelse
                @if ($appointments->hasPages())
                    <nav class="bh-profile-pagination" aria-label="Páginas del historial">{{ $appointments->links() }}</nav>
                @endif
            </section>

            <section class="bh-profile-settings" aria-label="Preferencias y recordatorios">
                <button class="bh-profile-setting" type="button" data-dialog-open="preferences-dialog" aria-controls="preferences-dialog">
                    <span class="bh-profile-setting-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 15.25a3.25 3.25 0 1 0 0-6.5 3.25 3.25 0 0 0 0 6.5Z"/><path d="m19.4 15 .1.1a1.7 1.7 0 1 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 1 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 1 1-2.4-2.4l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4a1.7 1.7 0 1 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 1 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V2a1.7 1.7 0 1 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 1 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 1 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z"/></svg></span>
                    <span><strong>Preferencias</strong><small>Tu barbero, servicio y notas</small></span>
                    <span class="bh-profile-setting-arrow" aria-hidden="true">›</span>
                </button>
                <button class="bh-profile-setting" type="button" data-dialog-open="reminders-dialog" aria-controls="reminders-dialog">
                    <span class="bh-profile-setting-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span>
                    <span><strong>Recordatorios</strong><small data-reminder-summary>{{ $remindersEnabled ? 'Activos para esta barbería' : 'Recibe un aviso para volver' }}</small></span>
                    <span class="bh-profile-setting-arrow" aria-hidden="true">›</span>
                </button>
            </section>
        </div>

        <dialog class="bh-profile-dialog" id="preferences-dialog" aria-labelledby="preferences-heading" data-profile-dialog>
            <div class="bh-profile-dialog-header">
                <div><p class="bh-profile-dialog-label">{{ $barbershop->name }}</p><h2 id="preferences-heading">Preferencias</h2></div>
                <button class="bh-profile-dialog-close" type="button" data-dialog-close aria-label="Cerrar preferencias"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"/></svg></button>
            </div>
            <form method="POST" action="{{ route('customer.profile.preferences.update', $barbershop) }}" class="bh-profile-form">
                @csrf
                @method('PUT')
                <div class="bh-profile-fields">
                    <label for="preferred-barber">Barbero preferido
                        <select id="preferred-barber" name="preferred_barber_id" aria-describedby="preferred-barber-error">
                            <option value="">Sin preferencia</option>
                            @foreach ($barbers as $barber)
                                <option value="{{ $barber->id }}" @selected((string) old('preferred_barber_id', $preferences['preferred_barber_id'] ?? '') === (string) $barber->id)>{{ $barber->display_name }}</option>
                            @endforeach
                        </select>
                        @error('preferred_barber_id')<span class="bh-profile-field-error" id="preferred-barber-error">{{ $message }}</span>@enderror
                    </label>
                    <label for="preferred-service">Servicio preferido
                        <select id="preferred-service" name="preferred_service_id" aria-describedby="preferred-service-error">
                            <option value="">Sin preferencia</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected((string) old('preferred_service_id', $preferences['preferred_service_id'] ?? '') === (string) $service->id)>{{ $service->name }}</option>
                            @endforeach
                        </select>
                        @error('preferred_service_id')<span class="bh-profile-field-error" id="preferred-service-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="bh-profile-field-full" for="preference-notes">Notas para tus próximas visitas
                        <textarea id="preference-notes" name="notes" maxlength="2000" aria-describedby="preference-notes-help preference-notes-error">{{ old('notes', $preferences['notes'] ?? '') }}</textarea>
                        <span class="bh-profile-helper" id="preference-notes-help">Comparte cualquier detalle que ayude a preparar tu próxima cita.</span>
                        @error('notes')<span class="bh-profile-field-error" id="preference-notes-error">{{ $message }}</span>@enderror
                    </label>
                </div>
                <div class="bh-profile-form-footer">
                    <span class="bh-profile-helper">Tus preferencias se guardan para esta barbería.</span>
                    <button class="bh-public-button" type="submit">Guardar preferencias</button>
                </div>
            </form>
        </dialog>

        <section class="bh-profile-reminders" data-customer-reminders
            data-subscribe-url="{{ route('customer.profile.push-subscriptions.store', $barbershop) }}"
            data-settings-url="{{ route('customer.profile.reminders.update', $barbershop) }}"
            data-vapid-public-key="{{ config('webpush.public_key') }}"
            data-timezone="{{ $barbershop->timezone }}"
            data-frequency="{{ isset($preferences['customer_reminders']['frequency_weeks']) ? 'weeks-2' : 'months-'.($preferences['customer_reminders']['frequency_months'] ?? 1) }}"
            data-enabled="{{ $remindersEnabled ? 'true' : 'false' }}">
            <dialog class="bh-profile-dialog" id="reminders-dialog" aria-labelledby="reminders-heading" data-profile-dialog>
                <div class="bh-profile-dialog-header">
                    <div><p class="bh-profile-dialog-label">{{ $barbershop->name }}</p><h2 id="reminders-heading">Recordatorios de corte</h2></div>
                    <button class="bh-profile-dialog-close" type="button" data-dialog-close aria-label="Cerrar recordatorios"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"/></svg></button>
                </div>
                <p class="bh-profile-reminder-copy">Recibe un aviso para volver a reservar. El plazo empieza desde tu último corte completado; si aún no tienes visitas, desde que lo actives.</p>
                <form class="bh-reminder-form">
                    <label for="reminder-frequency">Frecuencia
                        <select id="reminder-frequency" name="frequency" data-reminder-frequency>
                            <option value="weeks-2" @selected(($preferences['customer_reminders']['frequency_weeks'] ?? null) === 2)>Cada 2 semanas</option>
                            <option value="months-1" @selected(! isset($preferences['customer_reminders']['frequency_weeks']) && (int) ($preferences['customer_reminders']['frequency_months'] ?? 1) !== 2)>Cada mes</option>
                            <option value="months-2" @selected(! isset($preferences['customer_reminders']['frequency_weeks']) && (int) ($preferences['customer_reminders']['frequency_months'] ?? 1) === 2)>Cada 2 meses</option>
                        </select>
                    </label>
                    @if (! isset($preferences['customer_reminders']['frequency_weeks']) && (int) ($preferences['customer_reminders']['frequency_months'] ?? 1) === 3)
                        <p class="bh-profile-helper">Tu preferencia actual es cada 3 meses. Elige una frecuencia nueva para actualizarla.</p>
                    @endif
                    <button class="bh-public-button" type="button" data-reminder-enable>{{ $remindersEnabled ? 'Actualizar frecuencia' : 'Activar recordatorios' }}</button>
                    <button class="bh-profile-action" type="button" data-reminder-disable @if (! $remindersEnabled) hidden @endif>Desactivar</button>
                </form>
                <p class="bh-profile-helper" role="status" aria-live="polite" data-reminder-status>
                    @if ($remindersEnabled && ($dueAt = \App\Support\CustomerReminders::dueAt($customer, $barbershop)))
                        Próximo aviso: {{ $dueAt->timezone($barbershop->timezone)->locale('es')->translatedFormat('j \d\e F \d\e Y') }} ({{ $barbershop->timezone }}).
                    @endif
                </p>
            </dialog>
        </section>
    </div>
</x-public-booking-layout>
