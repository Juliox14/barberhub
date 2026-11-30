@include('platform.partials.security-alerts')

<details open data-security-section="audit-log" class="overflow-hidden rounded-xl border border-barvelio-border bg-barvelio-surface">
        <summary class="cursor-pointer px-5 py-5 text-lg font-bold text-barvelio-ivory outline-none hover:text-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-barvelio-gold sm:px-6">Eventos registrados</summary>
        <div class="flex flex-wrap items-center justify-between gap-3 border-y border-barvelio-border px-5 py-4 sm:px-6">
            <p class="text-sm text-barvelio-subtle">{{ $auditLogs->total() }} {{ $auditLogs->total() === 1 ? 'registro disponible' : 'registros disponibles' }}.</p>
            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-barvelio-surface-muted px-3 py-1.5 text-xs font-medium text-barvelio-muted">Solo lectura</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-barvelio-border text-left text-sm">
                <thead class="bg-barvelio-surface-muted text-xs uppercase tracking-[0.08em] text-barvelio-subtle">
                    <tr>
                        <x-sortable-heading column="created_at" label="Fecha" :sort="$sortState['sort']" :direction="$sortState['direction']" class="sm:px-6" />
                        <x-sortable-heading column="event" label="Evento" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                        <x-sortable-heading column="actor" label="Actor" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                        <x-sortable-heading column="subject" label="Sujeto" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                        <x-sortable-heading column="barbershop" label="Barbería del evento" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                        <x-sortable-heading column="metadata" label="Detalles" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                        <x-sortable-heading column="ip_address" label="IP" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                        <x-sortable-heading column="user_agent" label="Navegador" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-barvelio-border">
                    @forelse ($auditLogs as $auditLog)
                        <tr class="align-top transition hover:bg-barvelio-surface-muted/40">
                            <td class="whitespace-nowrap px-5 py-4 text-barvelio-muted sm:px-6">{{ $auditLog->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="px-5 py-4 font-mono text-xs text-barvelio-gold-soft">{{ $auditLog->event }}</td>
                            <td class="px-5 py-4 text-barvelio-muted">
                                @include('platform.partials.security-audit-account', ['account' => $auditLog->actor, 'fallback' => $auditLog->actor_id === null ? 'Invitado' : 'Cuenta eliminada (#'.$auditLog->actor_id.')'])
                            </td>
                            <td class="px-5 py-4 text-barvelio-muted">
                                @if ($auditLog->hasUserSubject())
                                    @include('platform.partials.security-audit-account', ['account' => $auditLog->subjectUser, 'fallback' => $auditLog->subject_id === null ? '—' : 'Cuenta eliminada (#'.$auditLog->subject_id.')'])
                                @elseif (str_starts_with($auditLog->event, 'platform.barbershop.'))
                                    @if ($auditLog->subject_id === null)
                                        —
                                    @elseif ($auditLog->subjectBarbershop)
                                        <p>{{ $auditLog->subjectBarbershop->name }}</p>
                                        <p class="mt-1 text-xs text-barvelio-subtle">Barbería #{{ $auditLog->subject_id }}</p>
                                    @else
                                        <p>{{ $auditLog->metadata['name'] ?? 'Barbería eliminada' }} (eliminada)</p>
                                        <p class="mt-1 text-xs text-barvelio-subtle">Barbería #{{ $auditLog->subject_id }}</p>
                                    @endif
                                @else
                                    {{ $auditLog->subject_id === null ? '—' : 'Sujeto #'.$auditLog->subject_id }}
                                @endif
                            </td>
                            <td class="px-5 py-4 text-barvelio-muted">
                                @if ($auditLog->eventBarbershop)
                                    <p>{{ $auditLog->eventBarbershop->name }}</p>
                                    <p class="mt-1 text-xs text-barvelio-subtle">Barbería #{{ $auditLog->barbershop_id }}</p>
                                @elseif (str_starts_with($auditLog->event, 'login.') || in_array($auditLog->event, ['logout', 'password.updated', 'password.reset', 'session.transfer_confirmed'], true))
                                    Sin barbería asociada al evento
                                @elseif ($auditLog->hasShopSubject() && $auditLog->subjectBarbershop)
                                    <p>{{ $auditLog->subjectBarbershop->name }}</p>
                                    <p class="mt-1 text-xs text-barvelio-subtle">Barbería #{{ $auditLog->subject_id }}</p>
                                @elseif ($auditLog->hasShopSubject() && $auditLog->subject_id !== null)
                                    <p>{{ $auditLog->metadata['name'] ?? 'Barbería eliminada' }} (eliminada)</p>
                                    <p class="mt-1 text-xs text-barvelio-subtle">Barbería #{{ $auditLog->subject_id }}</p>
                                @elseif ($auditLog->barbershop_id !== null)
                                    <p>{{ $auditLog->metadata['name'] ?? 'Barbería eliminada' }} (eliminada)</p>
                                    <p class="mt-1 text-xs text-barvelio-subtle">Barbería #{{ $auditLog->barbershop_id }}</p>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="max-w-xl px-5 py-4 text-xs text-barvelio-subtle">
                                @if ($auditLog->metadata !== [])
                                    <pre class="whitespace-pre-wrap break-words font-mono">{{ json_encode($auditLog->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                @endif
                            </td>
                            <td class="max-w-xs break-all px-5 py-4 text-xs text-barvelio-subtle">{{ $auditLog->ip_address ?? '—' }}</td>
                            <td class="max-w-xs break-words px-5 py-4 text-xs text-barvelio-subtle">{{ $auditLog->user_agent ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-14 text-center text-sm text-barvelio-subtle sm:px-6">Todavía no hay eventos de seguridad registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($auditLogs->hasPages())
            <nav class="flex flex-col gap-3 border-t border-barvelio-border px-5 py-4 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-6" aria-label="Paginación de la bitácora">
                <p class="text-barvelio-subtle">Mostrando {{ $auditLogs->firstItem() }}–{{ $auditLogs->lastItem() }} de {{ $auditLogs->total() }}</p>
                <div class="flex gap-2">
                    @if ($auditLogs->onFirstPage())<span class="rounded-lg border border-barvelio-border px-3 py-2 text-barvelio-subtle">Anterior</span>@else<a href="{{ $auditLogs->previousPageUrl() }}" class="rounded-lg border border-barvelio-border px-3 py-2 font-medium text-barvelio-muted transition hover:border-barvelio-gold-soft/50 hover:text-barvelio-gold-soft">Anterior</a>@endif
                    @if ($auditLogs->hasMorePages())<a href="{{ $auditLogs->nextPageUrl() }}" class="rounded-lg border border-barvelio-border px-3 py-2 font-medium text-barvelio-muted transition hover:border-barvelio-gold-soft/50 hover:text-barvelio-gold-soft">Siguiente</a>@else<span class="rounded-lg border border-barvelio-border px-3 py-2 text-barvelio-subtle">Siguiente</span>@endif
                </div>
            </nav>
        @endif
</details>
