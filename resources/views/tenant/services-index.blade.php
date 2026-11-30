<x-tenant-layout :barbershop="$barbershop" :role-label="$roleLabel" active-page="services" :can-manage-members="$canManageMembers">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-[-0.03em] text-barvelio-ivory sm:text-3xl">Servicios de {{ $barbershop->name }}</h1>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-barvelio-subtle">Administra el catálogo, precio, duración y disponibilidad operativa de cada servicio.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="#service-categories" class="inline-flex min-h-11 w-fit items-center justify-center rounded-lg border border-barvelio-border px-4 py-2.5 text-sm font-semibold text-barvelio-muted transition hover:bg-barvelio-surface-muted hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Administrar categorías</a>
                <button
                    type="button"
                    class="inline-flex min-h-11 w-fit items-center justify-center rounded-lg bg-barvelio-gold px-4 py-2.5 text-sm font-semibold text-barvelio-dark transition hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold"
                    data-slide-over-trigger
                    x-on:click="$dispatch('form-slide-over-open', { id: 'create-service' })"
                >
                    Crear servicio
                </button>
            </div>
        </header>

        <section id="service-categories" class="space-y-5 rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6" aria-labelledby="service-categories-heading">
            <header>
                <h2 id="service-categories-heading" class="font-semibold text-barvelio-ivory">Administrar categorías</h2>
                <p class="mt-1 text-sm text-barvelio-subtle">Organiza los servicios de esta barbería. Los servicios sin categoría se conservan sin cambios.</p>
            </header>

            <form method="POST" action="{{ route('tenant.service-categories.store', $barbershop) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="category-name" class="mb-2 block text-sm font-semibold text-barvelio-muted">Nueva categoría</label>
                    <input id="category-name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" placeholder="Ej. Cortes">
                </div>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-4 py-2.5 text-sm font-semibold text-barvelio-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Crear categoría</button>
            </form>

            @if ($serviceCategories->isNotEmpty())
                <ul class="divide-y divide-barvelio-border rounded-lg border border-barvelio-border">
                    @foreach ($serviceCategories as $category)
                        <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                            <form method="POST" action="{{ route('tenant.service-categories.update', [$barbershop, $category]) }}" class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center">
                                @csrf
                                @method('PUT')
                                <label for="category-{{ $category->id }}" class="sr-only">Nombre de la categoría</label>
                                <input id="category-{{ $category->id }}" name="name" type="text" value="{{ $category->name }}" required maxlength="255" class="block min-h-10 min-w-0 flex-1 rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-barvelio-border px-3 py-2 text-sm font-semibold text-barvelio-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Guardar nombre</button>
                            </form>
                            <div class="flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('tenant.service-categories.move-up', [$barbershop, $category]) }}">@csrf<button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-barvelio-border px-3 py-2 text-sm font-semibold text-barvelio-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" aria-label="Subir {{ $category->name }}">Subir</button></form>
                                <form method="POST" action="{{ route('tenant.service-categories.move-down', [$barbershop, $category]) }}">@csrf<button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-barvelio-border px-3 py-2 text-sm font-semibold text-barvelio-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" aria-label="Bajar {{ $category->name }}">Bajar</button></form>
                                <form method="POST" action="{{ route('tenant.service-categories.destroy', [$barbershop, $category]) }}">@csrf @method('DELETE')<button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-red-900/60 px-3 py-2 text-sm font-semibold text-red-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-400">Eliminar</button></form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-barvelio-subtle">Todavía no hay categorías.</p>
            @endif
        </section>

        <section class="overflow-hidden rounded-xl border border-barvelio-border bg-barvelio-surface" aria-labelledby="services-heading">
            <header class="flex flex-col gap-2 border-b border-barvelio-border px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 id="services-heading" class="font-semibold text-barvelio-ivory">Catálogo de servicios</h2>
                    <p class="mt-1 text-sm text-barvelio-subtle">El estado activo controla qué servicios podrán ofrecerse en agenda.</p>
                </div>
                <span class="inline-flex w-fit items-center rounded-lg border border-barvelio-border bg-barvelio-surface/70 px-3 py-2 text-sm text-barvelio-muted">
                    {{ $services->where('active', true)->count() }} {{ $services->where('active', true)->count() === 1 ? 'servicio activo' : 'servicios activos' }}
                </span>
            </header>

            @if ($services->isNotEmpty())
                <div class="hidden grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)_8rem_8rem_8rem_auto] gap-4 border-b border-barvelio-border px-6 py-3 text-xs font-semibold uppercase tracking-wide text-barvelio-subtle xl:grid">
                    <x-sortable-grid-heading column="name" label="Servicio" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                    <x-sortable-grid-heading column="description" label="Descripción" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                    <x-sortable-grid-heading column="price" label="Precio" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                    <x-sortable-grid-heading column="duration" label="Duración" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                    <x-sortable-grid-heading column="status" label="Estado" :sort="$sortState['sort']" :direction="$sortState['direction']" />
                    <span class="text-right">Acciones</span>
                </div>
                <div class="divide-y divide-barvelio-border">
                    @foreach ($services as $service)
                        <article class="grid gap-4 px-5 py-5 sm:px-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)_8rem_8rem_8rem_auto] xl:items-center">
                            <div>
                                <p class="font-semibold text-barvelio-ivory">{{ $service->name }}</p>
                                <p class="text-sm text-barvelio-subtle">{{ $service->category?->name ?? 'Sin categoría' }}</p>
                                <p class="text-sm text-barvelio-subtle xl:hidden">{{ $service->description ?: 'Sin descripción' }}</p>
                            </div>
                            <p class="hidden text-sm text-barvelio-muted xl:block">{{ $service->description ?: 'Sin descripción' }}</p>
                            <p class="text-sm text-barvelio-muted">${{ number_format((float) $service->price, 2) }} <span class="text-barvelio-subtle xl:hidden">· precio</span></p>
                            <p class="text-sm text-barvelio-muted">{{ $service->duration_minutes }} min</p>
                            <p class="text-sm {{ $service->active ? 'text-emerald-200' : 'text-barvelio-subtle' }}">{{ $service->active ? 'Activo' : 'Inactivo' }}</p>
                            <button
                                type="button"
                                class="inline-flex min-h-10 w-full items-center justify-center rounded-lg border border-barvelio-border px-4 py-2 text-sm font-semibold text-barvelio-muted transition hover:border-barvelio-border hover:bg-barvelio-surface-muted hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold xl:w-auto"
                                data-slide-over-trigger
                                x-on:click="$dispatch('form-slide-over-open', { id: 'service-{{ $service->id }}' })"
                            >
                                Editar
                            </button>
                        </article>

                        <x-form-slide-over
                            id="service-{{ $service->id }}"
                            title="Editar servicio"
                            description="Actualiza los datos del servicio."
                            :open="old('form_context') === 'service-'.$service->id"
                        >
                            <form id="service-update-{{ $service->id }}" method="POST" action="{{ route('tenant.services.update', [$barbershop, $service]) }}" class="space-y-5">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="form_context" value="service-{{ $service->id }}">

                                <div>
                                    <label for="name-{{ $service->id }}" class="mb-2 block text-sm font-semibold text-barvelio-muted">Nombre</label>
                                    <input id="name-{{ $service->id }}" name="name" type="text" value="{{ old('form_context') === 'service-'.$service->id ? old('name', $service->name) : $service->name }}" required class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                                </div>
                                <div>
                                    <label for="description-{{ $service->id }}" class="mb-2 block text-sm font-semibold text-barvelio-muted">Descripción</label>
                                    <input id="description-{{ $service->id }}" name="description" type="text" value="{{ old('form_context') === 'service-'.$service->id ? old('description', $service->description) : $service->description }}" class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" placeholder="Opcional">
                                </div>
                                <div>
                                    <label for="price-{{ $service->id }}" class="mb-2 block text-sm font-semibold text-barvelio-muted">Precio</label>
                                    <input id="price-{{ $service->id }}" name="price" type="number" min="0" step="0.01" value="{{ old('form_context') === 'service-'.$service->id ? old('price', $service->price) : $service->price }}" required class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" @if ($errors->has('price')) aria-invalid="true" @endif>
                                </div>
                                <div>
                                    <label for="duration-{{ $service->id }}" class="mb-2 block text-sm font-semibold text-barvelio-muted">Duración (minutos)</label>
                                    <input id="duration-{{ $service->id }}" name="duration_minutes" type="number" min="1" max="1440" step="1" value="{{ old('form_context') === 'service-'.$service->id ? old('duration_minutes', $service->duration_minutes) : $service->duration_minutes }}" required class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                                </div>
                                <div>
                                    <label for="service-category-{{ $service->id }}" class="mb-2 block text-sm font-semibold text-barvelio-muted">Categoría</label>
                                    <select id="service-category-{{ $service->id }}" name="service_category_id" class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                                        <option value="">Sin categoría</option>
                                        @foreach ($serviceCategories as $category)
                                            <option value="{{ $category->id }}" @selected((string) (old('form_context') === 'service-'.$service->id ? old('service_category_id', $service->service_category_id) : $service->service_category_id) === (string) $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="active-{{ $service->id }}" class="mb-2 block text-sm font-semibold text-barvelio-muted">Estado</label>
                                    <select id="active-{{ $service->id }}" name="active" class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                                        <option value="1" @selected(old('form_context') === 'service-'.$service->id ? old('active', $service->active) : $service->active)>Activo</option>
                                        <option value="0" @selected(old('form_context') === 'service-'.$service->id ? ! old('active', $service->active) : ! $service->active)>Inactivo</option>
                                    </select>
                                </div>
                            </form>

                            <x-slot:footer>
                                <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-barvelio-border px-4 py-2.5 text-sm font-semibold text-barvelio-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" x-on:click="hidePanel()">Cancelar</button>
                                <button type="submit" form="service-update-{{ $service->id }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-5 py-2.5 text-sm font-semibold text-barvelio-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Guardar cambios</button>
                            </x-slot:footer>
                        </x-form-slide-over>
                    @endforeach
                </div>
            @else
                <div class="px-5 py-14 text-center sm:px-6">
                    <h3 class="font-semibold text-barvelio-ivory">Todavía no hay servicios</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-barvelio-subtle">Crea el primer servicio para preparar el catálogo comercial de la barbería.</p>
                    <button type="button" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-4 py-2.5 text-sm font-semibold text-barvelio-dark" data-slide-over-trigger x-on:click="$dispatch('form-slide-over-open', { id: 'create-service' })">Crear servicio</button>
                </div>
            @endif
        </section>

        <x-form-slide-over id="create-service" title="Crear servicio" description="Los datos se guardan dentro de esta barbería." :open="old('form_context') === 'create-service'">
            <form id="service-create" method="POST" action="{{ route('tenant.services.store', $barbershop) }}" class="space-y-5">
                @csrf
                <input type="hidden" name="form_context" value="create-service">
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-barvelio-muted">Nombre</label>
                    <input id="name" name="name" type="text" value="{{ old('form_context') === 'create-service' ? old('name') : '' }}" required class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" placeholder="Ej. Corte clásico">
                </div>
                <div>
                    <label for="description" class="mb-2 block text-sm font-semibold text-barvelio-muted">Descripción</label>
                    <input id="description" name="description" type="text" value="{{ old('form_context') === 'create-service' ? old('description') : '' }}" class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" placeholder="Opcional">
                </div>
                <div>
                    <label for="price" class="mb-2 block text-sm font-semibold text-barvelio-muted">Precio</label>
                    <input id="price" name="price" type="number" min="0" step="0.01" value="{{ old('form_context') === 'create-service' ? old('price') : '' }}" required class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                </div>
                <div>
                    <label for="duration_minutes" class="mb-2 block text-sm font-semibold text-barvelio-muted">Duración (minutos)</label>
                    <input id="duration_minutes" name="duration_minutes" type="number" min="1" max="1440" step="1" value="{{ old('form_context') === 'create-service' ? old('duration_minutes') : '' }}" required class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                </div>
                <div>
                    <label for="create-service-category" class="mb-2 block text-sm font-semibold text-barvelio-muted">Categoría</label>
                    <select id="create-service-category" name="service_category_id" class="block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                        <option value="">Sin categoría</option>
                        @foreach ($serviceCategories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('service_category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
            <x-slot:footer>
                <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-barvelio-border px-4 py-2.5 text-sm font-semibold text-barvelio-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" x-on:click="hidePanel()">Cancelar</button>
                <button type="submit" form="service-create" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-5 py-2.5 text-sm font-semibold text-barvelio-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Guardar servicio</button>
            </x-slot:footer>
        </x-form-slide-over>
    </div>
</x-tenant-layout>
