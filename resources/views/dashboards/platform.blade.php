<x-platform-layout :title="'Dashboard global · '.config('app.name', 'Barvel')">
    <div class="mx-auto max-w-[1440px] space-y-6">
        <header class="flex flex-col justify-between gap-4 xl:flex-row xl:items-end">
            <div>
                <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory sm:text-4xl">Dashboard global</h1>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-barvelio-subtle">Vista real de la plataforma {{ config('app.name', 'Barvel') }}: barberías, cuentas y membresías registradas.</p>
            </div>
            <a href="{{ route('platform.barbershops.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-barvelio-gold px-4 py-3 text-sm font-bold text-barvelio-dark shadow-[0_10px_24px_rgb(var(--bh-gold-rgb)_/_0.13)] transition hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                </svg>
                Agregar barbería
            </a>
        </header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicadores de plataforma">
            <article class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5 shadow-[0_14px_35px_rgba(0,0,0,0.16)]">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-barvelio-muted">Barberías activas</p>
                        <p class="mt-3 text-4xl font-bold tracking-[-0.04em] text-barvelio-ivory">{{ $activeBarbershops }}</p>
                    </div><span class="rounded-lg bg-barvelio-gold/10 p-2.5 text-barvelio-gold-soft"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 21V9l8-5 8 5v12M2 21h20M8 21v-5h8v5" />
                        </svg></span>
                </div>
                <p class="mt-4 text-xs text-barvelio-subtle">Estado activo registrado.</p>
            </article>
            <article class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5 shadow-[0_14px_35px_rgba(0,0,0,0.16)]">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-barvelio-muted">Usuarios registrados</p>
                        <p class="mt-3 text-4xl font-bold tracking-[-0.04em] text-barvelio-ivory">{{ $registeredUsers }}</p>
                    </div><span class="rounded-lg bg-sky-400/10 p-2.5 text-sky-300"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg></span>
                </div>
                <p class="mt-4 text-xs text-barvelio-subtle">Todas las cuentas de la plataforma.</p>
            </article>
            <article class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5 shadow-[0_14px_35px_rgba(0,0,0,0.16)]">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-barvelio-muted">Membresías activas</p>
                        <p class="mt-3 text-4xl font-bold tracking-[-0.04em] text-barvelio-ivory">{{ $activeMemberships }}</p>
                    </div><span class="rounded-lg bg-emerald-400/10 p-2.5 text-emerald-300"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
                        </svg></span>
                </div>
                <p class="mt-4 text-xs text-barvelio-subtle">Relaciones activas con barberías.</p>
            </article>
            <article class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5 shadow-[0_14px_35px_rgba(0,0,0,0.16)]">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-barvelio-muted">Barberías inactivas</p>
                        <p class="mt-3 text-4xl font-bold tracking-[-0.04em] text-barvelio-ivory">{{ $inactiveBarbershops }}</p>
                    </div><span class="rounded-lg bg-rose-400/10 p-2.5 text-rose-300"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 2.5 17.4A2 2 0 0 0 4.2 20h15.6a2 2 0 0 0 1.7-2.6L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                        </svg></span>
                </div>
                <p class="mt-4 text-xs text-barvelio-subtle">Estado inactivo registrado.</p>
            </article>
        </section>

        <section class="grid gap-6 xl:grid-cols-[minmax(0,1.45fr)_minmax(300px,0.55fr)]">
            <article class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <div>
                        <h2 class="text-lg font-bold text-barvelio-ivory">Distribución de la plataforma</h2>
                        <p class="mt-1 text-sm text-barvelio-subtle">Estados reales de las barberías registradas.</p>
                    </div><a href="{{ route('platform.barbershops.index') }}" class="text-sm font-semibold text-barvelio-gold-soft underline decoration-barvelio-gold-soft/40 underline-offset-4 hover:text-barvelio-gold-soft">Ver barberías</a>
                </div>
                <div class="mt-8 grid gap-6 sm:grid-cols-2">
                    <div class="rounded-lg bg-barvelio-surface-muted p-5">
                        <div class="flex items-center justify-between gap-4"><span class="flex items-center gap-2 text-sm font-medium text-barvelio-muted"><span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>Activas</span><span class="text-2xl font-bold text-barvelio-ivory">{{ $activeBarbershops }}</span></div>
                        <div class="mt-4 h-2 overflow-hidden rounded-full bg-barvelio-surface-muted">
                            <div class="h-full rounded-full bg-emerald-400" style="width: {{ $activeBarbershops + $inactiveBarbershops > 0 ? round(($activeBarbershops / ($activeBarbershops + $inactiveBarbershops)) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                    <div class="rounded-lg bg-barvelio-surface-muted p-5">
                        <div class="flex items-center justify-between gap-4"><span class="flex items-center gap-2 text-sm font-medium text-barvelio-muted"><span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span>Inactivas</span><span class="text-2xl font-bold text-barvelio-ivory">{{ $inactiveBarbershops }}</span></div>
                        <div class="mt-4 h-2 overflow-hidden rounded-full bg-barvelio-surface-muted">
                            <div class="h-full rounded-full bg-rose-400" style="width: {{ $activeBarbershops + $inactiveBarbershops > 0 ? round(($inactiveBarbershops / ($activeBarbershops + $inactiveBarbershops)) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                </div>
            </article>
            <aside class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6">
                <h2 class="text-lg font-bold text-barvelio-ivory">Acciones disponibles</h2>
                <p class="mt-1 text-sm leading-6 text-barvelio-subtle">Las funciones habilitadas actualmente para el ámbito de plataforma.</p>
                <div class="mt-6 space-y-3"><a href="{{ route('platform.barbershops.index') }}" class="flex items-center justify-between rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-4 py-3 text-sm font-semibold text-barvelio-ivory transition hover:border-barvelio-gold-soft/40 hover:text-barvelio-gold-soft">Gestionar barberías <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" d="M4 10h12m-5-5 5 5-5 5" />
                        </svg></a><a href="{{ route('platform.barbershops.create') }}" class="flex items-center justify-between rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-4 py-3 text-sm font-semibold text-barvelio-ivory transition hover:border-barvelio-gold-soft/40 hover:text-barvelio-gold-soft">Registrar barbería <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" d="M4 10h12m-5-5 5 5-5 5" />
                        </svg></a></div>
            </aside>
        </section>

        <section class="overflow-hidden rounded-xl border border-barvelio-border bg-barvelio-surface">
            <div class="flex flex-col justify-between gap-4 border-b border-barvelio-border px-5 py-5 sm:flex-row sm:items-center sm:px-6">
                <div>
                    <h2 class="text-lg font-bold text-barvelio-ivory">Barberías recientes</h2>
                    <p class="mt-1 text-sm text-barvelio-subtle">Últimas barberías registradas en la plataforma.</p>
                </div><a href="{{ route('platform.barbershops.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-barvelio-gold-soft hover:text-barvelio-gold-soft">Ver listado completo <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M4 10h12m-5-5 5 5-5 5" />
                    </svg></a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-barvelio-border text-left text-sm">
                    <thead class="bg-barvelio-surface-muted text-xs uppercase tracking-[0.08em] text-barvelio-subtle">
                        <tr>
                            <x-sortable-heading column="name" label="Barbería" :sort="$sortState['sort']" :direction="$sortState['direction']" class="sm:px-6" />
                            <x-sortable-heading column="status" label="Estado" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="timezone" label="Zona horaria" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="country" label="País" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="region" label="Estado/Región" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="city" label="Ciudad" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="members" label="Miembros" :sort="$sortState['sort']" :direction="$sortState['direction']" class="text-right" />
                            <x-sortable-heading column="created_at" label="Registro" :sort="$sortState['sort']" :direction="$sortState['direction']" class="sm:px-6" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-barvelio-border">
                        <tr class="hidden"></tr>@forelse ($barbershops as $barbershop)<tr class="transition hover:bg-barvelio-surface-muted/40">
                            <td class="px-5 py-4 sm:px-6">
                                <p class="font-semibold text-barvelio-ivory">{{ $barbershop->name }}</p>
                                <p class="mt-0.5 text-xs text-barvelio-subtle">{{ $barbershop->slug }}</p>
                            </td>
                            <td class="px-5 py-4"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $barbershop->status === \App\Models\Barbershop::STATUS_ACTIVE ? 'bg-emerald-400/10 text-emerald-300' : 'bg-rose-400/10 text-rose-300' }}"><span class="h-1.5 w-1.5 rounded-full {{ $barbershop->status === \App\Models\Barbershop::STATUS_ACTIVE ? 'bg-emerald-400' : 'bg-rose-400' }}"></span>{{ $barbershop->status === \App\Models\Barbershop::STATUS_ACTIVE ? 'Activa' : 'Inactiva' }}</span></td>
                            <td class="px-5 py-4 text-barvelio-muted">{{ $barbershop->timezone }}</td>
                            <td class="px-5 py-4 text-barvelio-muted">{{ \App\Support\CountryNames::name($barbershop->country_code) ?? '—' }}</td>
                            <td class="px-5 py-4 text-barvelio-muted">{{ $barbershop->region ?: '—' }}</td>
                            <td class="px-5 py-4 text-barvelio-muted">{{ $barbershop->city ?: '—' }}</td>
                            <td class="px-5 py-4 text-right font-medium text-barvelio-muted">{{ $barbershop->memberships_count }}</td>
                            <td class="px-5 py-4 text-barvelio-subtle sm:px-6">{{ $barbershop->created_at->format('d/m/Y') }}</td>
                        </tr>@empty<tr>
                            <td colspan="8" class="px-5 py-12 text-center text-sm text-barvelio-subtle sm:px-6">Todavía no hay barberías registradas.</td>
                        </tr>@endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-platform-layout>