<x-tenant-layout :barbershop="$barbershop" :role-label="$roleLabel" :can-manage-members="$canManageMembers">
    <div x-data="dashboardRefresh($el)" class="mx-auto max-w-7xl space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" x-on:click="refresh()" x-bind:disabled="loading" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-barvelio-border px-3 text-sm font-semibold text-barvelio-muted transition hover:border-barvelio-gold/50 hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold disabled:cursor-wait disabled:opacity-60">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.2 7A6.5 6.5 0 0 0 5 4.5L3.5 6M3.5 6V2.5M3.5 6H7m-3.2 7A6.5 6.5 0 0 0 15 15.5l1.5-1.5m0 0v3.5m0-3.5H13"/></svg>
                <span x-text="loading ? 'Actualizando…' : 'Actualizar'">Actualizar</span>
            </button>
            <p x-show="status" x-cloak x-text="status" role="status" aria-live="polite" class="text-xs text-barvelio-subtle"></p>
            <div x-show="loading" x-cloak role="status" aria-live="polite" class="min-w-full rounded-lg border border-barvelio-border bg-barvelio-surface px-3 py-2.5 text-xs text-barvelio-muted">
                <span class="sr-only">Actualizando la jornada. El contenido actual sigue disponible.</span>
                <div class="grid grid-cols-3 gap-2" aria-hidden="true">
                    <span class="h-8 animate-pulse rounded-md bg-barvelio-surface-muted"></span>
                    <span class="h-8 animate-pulse rounded-md bg-barvelio-surface-muted"></span>
                    <span class="h-8 animate-pulse rounded-md bg-barvelio-surface-muted"></span>
                </div>
                <p class="mt-2">Actualizando la jornada… El contenido actual sigue disponible.</p>
            </div>
        </div>

        <div data-dashboard-content data-tenant="{{ $barbershop->slug }}" data-mode="{{ $dashboard['mode'] }}" x-bind:aria-busy="loading ? 'true' : 'false'">
            @if ($dashboard['mode'] === 'business')
                @include('dashboards.business', ['barbershop' => $barbershop, 'dashboard' => $dashboard])
            @else
                @include('dashboards.personal', ['barbershop' => $barbershop, 'dashboard' => $dashboard])
            @endif
        </div>
    </div>
</x-tenant-layout>
