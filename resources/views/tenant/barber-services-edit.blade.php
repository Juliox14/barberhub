<x-tenant-layout :barbershop="$barbershop" :role-label="$roleLabel" active-page="barber-services" :can-manage-members="$canManageMembers">
    <div class="mx-auto max-w-3xl space-y-6">
        <header>
            <h1 class="text-2xl font-bold tracking-[-0.03em] text-barvelio-ivory sm:text-3xl">Servicios de {{ $barber->display_name }}</h1>
            <p class="mt-1 text-sm leading-6 text-barvelio-subtle">Selecciona los servicios que este barbero puede ofrecer.</p>
        </header>

        <form method="POST" action="{{ $manager ? route('tenant.barber-services.update', [$barbershop, $barber]) : route('tenant.barber-services.self.update', $barbershop) }}" class="space-y-5 rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6">
            @csrf
            @method('PUT')
            <fieldset class="space-y-3">
                <legend class="mb-4 font-semibold text-barvelio-ivory">Catálogo de servicios</legend>
                @forelse ($services as $service)
                    <label for="service-{{ $service->id }}" class="flex cursor-pointer items-start gap-3 rounded-lg border border-barvelio-border p-4 hover:bg-barvelio-surface-muted/60">
                        <input id="service-{{ $service->id }}" name="service_ids[]" type="checkbox" value="{{ $service->id }}" @checked(in_array($service->id, old('service_ids', $barber->services->modelKeys()))) class="mt-1 rounded border-barvelio-border bg-barvelio-surface text-barvelio-gold-soft focus:ring-barvelio-gold">
                        <span class="min-w-0">
                            <span class="block font-semibold text-barvelio-ivory">{{ $service->name }}</span>
                            <span class="block text-sm text-barvelio-subtle">{{ $service->description ?: 'Sin descripción' }} · Precio base: ${{ number_format((float) $service->price, 2) }} · {{ $service->duration_minutes }} min</span>
                            @if ($canEditServicePrices && $barber->services->contains('id', $service->id))
                                <span id="service-price-label-{{ $service->id }}" class="mt-3 block text-sm font-semibold text-barvelio-muted">Precio personal (opcional)</span>
                                <input id="service-price-{{ $service->id }}" name="service_prices[{{ $service->id }}]" type="number" inputmode="decimal" aria-labelledby="service-price-label-{{ $service->id }}" min="0" max="999999.99" step="0.01" value="{{ old('service_prices.'.$service->id, $barber->services->firstWhere('id', $service->id)?->pivot->price_override) }}" placeholder="Usar precio base" class="mt-1 block min-h-11 w-full max-w-xs rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                                @error('service_prices.'.$service->id)<span class="mt-1 block text-sm text-rose-300">{{ $message }}</span>@enderror
                            @endif
                            @unless ($service->active)
                                <span class="mt-1 block text-xs text-barvelio-gold-soft">Servicio inactivo</span>
                            @endunless
                        </span>
                    </label>
                @empty
                    <p class="rounded-lg border border-barvelio-border p-4 text-sm text-barvelio-subtle">Todavía no hay servicios en esta barbería.</p>
                @endforelse
            </fieldset>

            <div class="flex flex-wrap justify-end gap-3 border-t border-barvelio-border pt-5">
                <a href="{{ $manager ? route('tenant.barbers.index', $barbershop) : route('tenant.dashboard', $barbershop) }}" class="inline-flex min-h-11 items-center rounded-lg border border-barvelio-border px-4 py-2.5 text-sm font-semibold text-barvelio-muted">Cancelar</a>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-5 py-2.5 text-sm font-semibold text-barvelio-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Guardar servicios</button>
            </div>
        </form>
    </div>
</x-tenant-layout>
