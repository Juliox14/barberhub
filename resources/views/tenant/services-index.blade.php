<x-tenant-layout :barbershop="$barbershop" :role-label="$roleLabel" active-page="services" :can-manage-members="$canManageMembers">
    @php
        $secondary = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-barvelio-border px-4 py-2.5 text-sm font-semibold text-barvelio-muted hover:bg-barvelio-surface-muted hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold';
        $primary = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-barvelio-gold px-4 py-2.5 text-sm font-semibold text-barvelio-dark hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold';
        $filterInput = 'min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle focus:border-barvelio-gold focus:outline-none focus:ring-1 focus:ring-barvelio-gold';
    @endphp
    <x-slot:feedback>
        @php
            $feedbackContext = old('form_context');
            $hasPanelErrors = $errors->any() && is_string($feedbackContext)
                && ($feedbackContext === 'create-service' || str_starts_with($feedbackContext, 'service-') || str_starts_with($feedbackContext, 'category-'));
        @endphp
        @unless ($hasPanelErrors || session('categories_open'))
            <x-form-feedback />
        @endunless
    </x-slot:feedback>
    <div class="mx-auto max-w-[1600px] space-y-5 sm:space-y-6" data-service-catalog data-tenant="{{ $barbershop->id }}" x-data="serviceCatalog($el)">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-[-0.03em] text-barvelio-ivory sm:text-3xl">Servicios de {{ $barbershop->name }}</h1>
                <p class="mt-1 text-sm leading-6 text-barvelio-muted">Tu catálogo, listo para la agenda. Gestiona precios, duración y disponibilidad.</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <button type="button" class="{{ $secondary }}" data-slide-over-trigger x-on:click="$dispatch('form-slide-over-open', { id: 'service-categories' })"><x-ui.icon name="categories" :size="16" />Categorías</button>
                <button type="button" class="{{ $primary }}" data-slide-over-trigger x-on:click="$dispatch('form-slide-over-open', { id: 'create-service' })"><x-ui.icon name="add" :size="16" />Crear servicio</button>
            </div>
        </header>

        <section class="min-w-0 rounded-2xl border border-barvelio-border bg-barvelio-surface" aria-labelledby="services-heading">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-barvelio-border px-4 py-4 sm:px-5">
                <div class="flex items-center gap-3">
                    <x-ui.icon name="services" class="text-barvelio-gold-soft" />
                    <h2 id="services-heading" class="text-base font-bold text-barvelio-ivory sm:text-lg">Catálogo de servicios</h2>
                </div>
                <p class="text-sm tabular-nums text-barvelio-subtle" role="status" data-service-count>{{ $services->count() }} {{ $services->count() === 1 ? 'servicio' : 'servicios' }}{{ $hasFilters ? ' encontrados' : ' en el catálogo' }}</p>
            </header>
            <form method="GET" action="{{ route('tenant.services.index', $barbershop) }}" role="search" aria-label="Filtrar servicios" class="grid grid-cols-2 items-end gap-3 border-b border-barvelio-border p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-[minmax(12rem,1fr)_12rem_10rem_auto]" x-on:submit.prevent="refresh()">
                @if ($sortState['requested'])
                    <input type="hidden" name="sort" value="{{ $sortState['sort'] }}">
                    <input type="hidden" name="direction" value="{{ $sortState['direction'] }}">
                @endif
                <div class="col-span-2 xl:col-span-1">
                    <label for="service-search" class="mb-2 block text-xs font-semibold text-barvelio-muted">Buscar servicios</label>
                    <div class="relative">
                        <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-3 text-barvelio-subtle" />
                        <input id="service-search" name="search" type="search" x-on:input="schedule()" maxlength="255" value="{{ $filters['search'] }}" placeholder="Nombre o descripción" class="{{ $filterInput }} pl-10">
                    </div>
                </div>
                <div>
                    <label for="category-filter" class="mb-2 block text-xs font-semibold text-barvelio-muted">Categoría</label>
                    <select id="category-filter" name="category" x-on:change="refresh()" class="{{ $filterInput }}">
                        <option value="">Todas las categorías</option>
                        <option value="uncategorized" @selected($filters['category'] === 'uncategorized')>Sin categoría</option>
                        @foreach ($serviceCategories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category'] === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status-filter" class="mb-2 block text-xs font-semibold text-barvelio-muted">Estado</label>
                    <select id="status-filter" name="status" x-on:change="refresh()" class="{{ $filterInput }}">
                        <option value="">Todos los estados</option>
                        <option value="active" @selected($filters['status'] === 'active')>Activo</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Inactivo</option>
                    </select>
                </div>
                <div class="col-span-2 flex flex-wrap gap-2 xl:col-span-1">
                    <button type="button" x-cloak x-show="hasFilters" x-on:click="clearFilters()" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-barvelio-gold-soft hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Limpiar filtros</button>
                </div>
            </form>

            <div x-cloak x-show="loading || error" class="flex flex-wrap items-center gap-3 px-5 py-3 text-sm text-barvelio-muted" role="status" aria-live="polite">
                <p x-text="loading ? 'Actualizando servicios… Se muestran los resultados anteriores.' : error"></p>
                <button type="button" x-show="error" x-on:click="refresh()" class="min-h-11 rounded-lg px-3 font-semibold text-barvelio-gold-soft hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Reintentar</button>
            </div>
            <div data-service-results x-on:click="followSort($event)" x-bind:aria-busy="loading" x-bind:inert="loading" x-bind:class="{ 'opacity-60': loading }">
            @if ($services->isNotEmpty())
                <table class="block w-full text-left text-sm lg:table">
                    <caption class="sr-only">Catálogo de servicios: precio, duración, estado y acciones de edición</caption>
                    <thead class="hidden border-b border-barvelio-border bg-barvelio-surface-muted/40 text-xs font-semibold text-barvelio-subtle lg:table-header-group">
                        <tr>
                            @foreach (['name' => 'Servicio', 'description' => 'Descripción', 'price' => 'Precio', 'duration' => 'Duración', 'status' => 'Estado'] as $column => $label)
                                <th scope="col" data-service-sort class="px-5 py-3" @if ($sortState['requested'] && $sortState['sort'] === $column) aria-sort="{{ $sortState['direction'] === 'asc' ? 'ascending' : 'descending' }}" @endif><x-sortable-grid-heading :column="$column" :label="$label" :sort="$sortState['sort']" :direction="$sortState['direction']" /></th>
                            @endforeach
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="block divide-y divide-barvelio-border lg:table-row-group">
                        @foreach ($services as $service)
                            <tr class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 px-4 py-4 hover:bg-barvelio-surface-muted/30 sm:px-5 lg:table-row" data-service-row>
                                <th scope="row" class="min-w-0 break-words text-left font-normal lg:max-w-xs lg:px-5 lg:py-4">
                                    <span class="block font-semibold text-barvelio-ivory">{{ $service->name }}</span>
                                    <span class="mt-1 block text-xs text-barvelio-subtle">{{ $service->category?->name ?? 'Sin categoría' }}</span>
                                </th>
                                <td class="col-span-2 row-start-2 break-words text-sm leading-6 text-barvelio-muted lg:max-w-sm lg:px-5 lg:py-4">{{ $service->description ?: 'Sin descripción' }}</td>
                                <td class="col-start-1 row-start-3 tabular-nums text-barvelio-ivory lg:whitespace-nowrap lg:px-5 lg:py-4"><span class="sr-only">Precio: </span>${{ number_format((float) $service->price, 2) }}</td>
                                <td class="col-start-1 row-start-4 tabular-nums text-barvelio-muted lg:whitespace-nowrap lg:px-5 lg:py-4"><span class="sr-only">Duración: </span>{{ $service->duration_minutes }} min</td>
                                <td class="col-start-2 row-start-3 lg:whitespace-nowrap lg:px-5 lg:py-4">
                                    <span class="inline-flex items-center gap-2 rounded-md px-2 py-1 text-xs font-medium {{ $service->active ? 'bg-emerald-400/10 text-emerald-200' : 'bg-barvelio-surface-muted text-barvelio-muted' }}"><span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $service->active ? 'bg-emerald-400' : 'bg-barvelio-subtle' }}"></span>{{ $service->active ? 'Activo' : 'Inactivo' }}</span>
                                </td>
                                <td class="col-start-2 row-start-1 text-right lg:px-3 lg:py-3">
                                    <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-barvelio-muted hover:bg-barvelio-surface-muted hover:text-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" aria-label="Editar {{ $service->name }}" title="Editar servicio" data-slide-over-trigger x-on:click="$dispatch('form-slide-over-open', { id: 'service-{{ $service->id }}' })"><x-ui.icon name="edit" /></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="flex flex-col items-center px-5 py-14 text-center sm:py-20">
                    <x-ui.icon :name="$hasFilters ? 'search' : 'services'" :size="32" class="mb-4 text-barvelio-subtle" />
                    <h3 class="text-lg font-semibold text-barvelio-ivory">{{ $hasFilters ? 'No encontramos servicios' : 'Todavía no hay servicios' }}</h3>
                    <p class="mt-2 max-w-md text-sm leading-6 text-barvelio-muted">{{ $hasFilters ? 'Prueba otro nombre o ajusta la categoría y el estado para ampliar la búsqueda.' : 'Crea tu primer servicio con su precio y duración para comenzar a organizar tu catálogo.' }}</p>
                    @if ($hasFilters)
                        <button type="button" x-on:click="clearFilters()" class="{{ $secondary }} mt-5">Limpiar filtros</button>
                    @else
                        <button type="button" class="{{ $primary }} mt-5" data-slide-over-trigger x-on:click="$dispatch('form-slide-over-open', { id: 'create-service' })"><x-ui.icon name="add" :size="16" />Crear servicio</button>
                    @endif
                </div>
            @endif
            </div>
        </section>

        <div data-service-editors>
            @foreach ($services as $service)
                @include('tenant.service-form', ['service' => $service])
            @endforeach
        </div>
        @include('tenant.service-form', ['service' => null])
        @include('tenant.service-categories-drawer')
    </div>
</x-tenant-layout>
