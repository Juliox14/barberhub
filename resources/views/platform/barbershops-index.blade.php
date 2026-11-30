<x-platform-layout :title="'Gestionar barberías · '.config('app.name', 'Barvel')" active-page="barbershops">
    <div class="mx-auto max-w-[1440px] space-y-6">
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory sm:text-4xl">Gestionar barberías</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-barvelio-subtle">Consulta las barberías registradas en {{ config('app.name', 'Barvel') }} y su estado actual dentro de la plataforma.</p>
            </div>
            <a href="{{ route('platform.barbershops.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-barvelio-gold px-4 py-3 text-sm font-bold text-barvelio-dark shadow-[0_10px_24px_rgb(var(--bh-gold-rgb)_/_0.13)] transition hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                Nueva barbería
            </a>
        </header>

        <section class="overflow-hidden rounded-xl border border-barvelio-border bg-barvelio-surface">
            <div class="flex flex-col justify-between gap-3 border-b border-barvelio-border px-5 py-5 sm:flex-row sm:items-center sm:px-6">
                <div>
                    <h2 class="text-lg font-bold text-barvelio-ivory">Barberías registradas</h2>
                    <p class="mt-1 text-sm text-barvelio-subtle">{{ $barbershops->total() }} {{ $barbershops->total() === 1 ? 'registro disponible' : 'registros disponibles' }}.</p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-full bg-barvelio-surface-muted px-3 py-1.5 text-xs font-medium text-barvelio-muted"><span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>Datos de plataforma</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-barvelio-border text-left text-sm">
                    <thead class="bg-barvelio-surface-muted text-xs uppercase tracking-[0.08em] text-barvelio-subtle">
                        <tr>
                            <x-sortable-heading column="name" label="Barbería" :sort="$sortState['sort']" :direction="$sortState['direction']" class="sm:px-6" />
                            <x-sortable-heading column="slug" label="Slug" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="country" label="País" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="region" label="Estado/Región" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="city" label="Ciudad" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="timezone" label="Zona horaria" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="status" label="Estado" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <x-sortable-heading column="created_at" label="Registro" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                            <th class="px-5 py-4 text-right font-semibold">Miembros</th>
                            <th class="px-5 py-4 text-right font-semibold sm:px-6">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-barvelio-border">
                        @forelse ($barbershops as $barbershop)
                            <tr class="transition hover:bg-barvelio-surface-muted/40">
                                <td class="px-5 py-4 sm:px-6"><p class="font-semibold text-barvelio-ivory">{{ $barbershop->name }}</p></td>
                                <td class="px-5 py-4 font-mono text-xs text-barvelio-subtle">{{ $barbershop->slug }}</td>
                                <td class="px-5 py-4 text-barvelio-muted">{{ \App\Support\CountryNames::name($barbershop->country_code) ?? '—' }}</td>
                                <td class="px-5 py-4 text-barvelio-muted">{{ $barbershop->region ?: '—' }}</td>
                                <td class="px-5 py-4 text-barvelio-muted">{{ $barbershop->city ?: '—' }}</td>
                                <td class="px-5 py-4 text-barvelio-muted">{{ $barbershop->timezone }}</td>
                                <td class="px-5 py-4"><span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-400/10 text-emerald-300' => $barbershop->status === \App\Models\Barbershop::STATUS_ACTIVE, 'bg-rose-400/10 text-rose-300' => $barbershop->status !== \App\Models\Barbershop::STATUS_ACTIVE])><span @class(['h-1.5 w-1.5 rounded-full', 'bg-emerald-400' => $barbershop->status === \App\Models\Barbershop::STATUS_ACTIVE, 'bg-rose-400' => $barbershop->status !== \App\Models\Barbershop::STATUS_ACTIVE])></span>{{ $barbershop->status === \App\Models\Barbershop::STATUS_ACTIVE ? 'Activa' : 'Inactiva' }}</span></td>
                                <td class="px-5 py-4 text-barvelio-subtle">{{ $barbershop->created_at->format('d/m/Y') }}</td>
                                <td class="px-5 py-4 text-right font-medium text-barvelio-muted"><a href="{{ route('platform.members.index', ['barbershop' => $barbershop->slug]) }}" class="text-barvelio-gold-soft underline underline-offset-4 hover:text-barvelio-gold-soft" aria-label="Ver miembros de {{ $barbershop->name }}">Ver miembros</a></td>
                                <td class="px-5 py-4 sm:px-6">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('platform.barbershops.edit', $barbershop) }}" class="rounded-lg border border-barvelio-border px-3 py-2 text-xs font-bold text-barvelio-muted transition hover:border-barvelio-gold-soft/50 hover:text-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Editar</a>
                                        <form method="POST" action="{{ route('platform.barbershops.destroy', $barbershop) }}" onsubmit="return confirm('¿Eliminar esta barbería? Esta acción no se puede deshacer.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-500/40 px-3 py-2 text-xs font-bold text-rose-200 transition hover:border-rose-300 hover:bg-rose-500/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-300">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-5 py-14 text-center text-sm text-barvelio-subtle sm:px-6">Todavía no hay barberías registradas. Crea la primera para comenzar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($barbershops->hasPages())
                <nav class="flex flex-col gap-3 border-t border-barvelio-border px-5 py-4 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-6" aria-label="Paginación de barberías">
                    <p class="text-barvelio-subtle">Mostrando {{ $barbershops->firstItem() }}–{{ $barbershops->lastItem() }} de {{ $barbershops->total() }}</p>
                    <div class="flex gap-2">
                        @if ($barbershops->onFirstPage())<span class="rounded-lg border border-barvelio-border px-3 py-2 text-barvelio-subtle">Anterior</span>@else<a href="{{ $barbershops->previousPageUrl() }}" class="rounded-lg border border-barvelio-border px-3 py-2 font-medium text-barvelio-muted transition hover:border-barvelio-gold-soft/50 hover:text-barvelio-gold-soft">Anterior</a>@endif
                        @if ($barbershops->hasMorePages())<a href="{{ $barbershops->nextPageUrl() }}" class="rounded-lg border border-barvelio-border px-3 py-2 font-medium text-barvelio-muted transition hover:border-barvelio-gold-soft/50 hover:text-barvelio-gold-soft">Siguiente</a>@else<span class="rounded-lg border border-barvelio-border px-3 py-2 text-barvelio-subtle">Siguiente</span>@endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
</x-platform-layout>
