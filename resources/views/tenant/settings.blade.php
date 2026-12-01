<x-tenant-layout :barbershop="$barbershop" :role-label="$roleLabel" active-page="settings" :can-manage-members="$canManageMembers">
    <div class="mx-auto max-w-3xl space-y-6">
        <header>
            <h1 class="text-2xl font-bold tracking-[-0.03em] text-barvelio-ivory sm:text-3xl">Configuración de servicios</h1>
            <p class="mt-1 text-sm leading-6 text-barvelio-subtle">Define si los barberos pueden editar sus precios personales sin cambiar los precios base.</p>
        </header>

        @if (session('status'))
            <p role="status" aria-live="polite" class="rounded-lg border border-emerald-800 bg-emerald-950/40 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('tenant.settings.update', $barbershop) }}" class="space-y-5 rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6">
            @csrf
            @method('PUT')
            <label for="barbers_can_edit_service_prices" class="flex items-start gap-3 rounded-lg border border-barvelio-border p-4">
                <input id="barbers_can_edit_service_prices" name="barbers_can_edit_service_prices" type="checkbox" value="1" @checked(old('barbers_can_edit_service_prices', $barbershop->barbers_can_edit_service_prices)) class="mt-1 rounded border-barvelio-border bg-barvelio-surface text-barvelio-gold-soft focus:ring-barvelio-gold">
                <span>
                    <span class="block font-semibold text-barvelio-ivory">Precios personales de servicios</span>
                    <span class="mt-1 block text-sm leading-6 text-barvelio-subtle">Permitir que cada barbero cambie o borre el precio personal de sus servicios asignados. Si se desactiva, se conserva cada precio personal y vuelve a aplicarse el precio base.</span>
                </span>
            </label>
            @error('barbers_can_edit_service_prices')<p role="alert" class="text-sm text-rose-300">{{ $message }}</p>@enderror

            <div class="flex justify-end border-t border-barvelio-border pt-5">
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-5 py-2.5 text-sm font-semibold text-barvelio-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Guardar configuración</button>
            </div>
        </form>
    </div>
</x-tenant-layout>
