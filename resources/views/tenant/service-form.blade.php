@php
    $context = $service ? 'service-'.$service->id : 'create-service';
    $submitted = old('form_context') === $context;
    $formId = $service ? 'service-update-'.$service->id : 'service-create';
    $nameId = $service ? 'name-'.$service->id : 'name';
    $value = fn (string $field, mixed $default = '') => $submitted ? old($field, $default) : $default;
    $inputClass = 'block min-h-11 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle focus:border-barvelio-gold focus:outline-none focus:ring-1 focus:ring-barvelio-gold';
@endphp

<x-form-slide-over :id="$context" :title="$service ? 'Editar servicio' : 'Crear servicio'" description="Define qué ofreces, cuánto cuesta y el tiempo que necesitas." :open="$submitted">
    <form id="{{ $formId }}" method="POST" action="{{ $service ? route('tenant.services.update', [$barbershop, $service]) : route('tenant.services.store', $barbershop) }}" class="space-y-6" x-data="{ saving: false }" x-on:submit="saving = true" x-bind:aria-busy="saving">
        @csrf
        @if ($service) @method('PUT') @endif
        <input type="hidden" name="form_context" value="{{ $context }}">
        @if ($submitted && $errors->any())
            <div role="alert" class="rounded-lg border border-red-400/30 bg-red-400/5 p-4 text-sm text-red-200">
                <p class="font-semibold">Revisa los campos indicados. No se guardaron los cambios.</p>
            </div>
        @endif
        <div class="space-y-5">
            <div>
                <label for="{{ $nameId }}" class="mb-2 block text-sm font-semibold text-barvelio-ivory">Nombre del servicio</label>
                <input id="{{ $nameId }}" name="name" type="text" value="{{ $value('name', $service?->name ?? '') }}" required maxlength="255" placeholder="Ej. Corte clásico" class="{{ $inputClass }}" @if ($submitted && $errors->has('name')) aria-invalid="true" aria-describedby="{{ $context }}-name-error" @endif>
                @if ($submitted) <x-input-error id="{{ $context }}-name-error" :messages="$errors->get('name')" class="mt-2 !text-red-200" /> @endif
            </div>
            <div>
                <label for="{{ $context }}-description-input" class="mb-2 block text-sm font-semibold text-barvelio-ivory">Descripción <span class="font-normal text-barvelio-subtle">· opcional</span></label>
                <textarea id="{{ $context }}-description-input" name="description" rows="3" maxlength="2000" placeholder="Qué incluye el servicio" class="{{ $inputClass }}" @if ($submitted && $errors->has('description')) aria-invalid="true" aria-describedby="{{ $context }}-description-error" @endif>{{ $value('description', $service?->description ?? '') }}</textarea>
                @if ($submitted) <x-input-error id="{{ $context }}-description-error" :messages="$errors->get('description')" class="mt-2 !text-red-200" /> @endif
            </div>
        </div>
        <fieldset class="grid gap-5 border-t border-barvelio-border pt-5 sm:grid-cols-2">
            <legend class="sr-only">Precio y duración</legend>
            <div>
                <label for="{{ $context }}-price" class="mb-2 block text-sm font-semibold text-barvelio-ivory">Precio ($)</label>
                <input id="{{ $context }}-price" name="price" type="number" min="0" step="0.01" required value="{{ $value('price', $service?->price ?? '') }}" placeholder="0.00" class="{{ $inputClass }} tabular-nums" @if ($submitted && $errors->has('price')) aria-invalid="true" aria-describedby="{{ $context }}-price-error" @endif>
                @if ($submitted) <x-input-error id="{{ $context }}-price-error" :messages="$errors->get('price')" class="mt-2 !text-red-200" /> @endif
            </div>
            <div>
                <label for="{{ $context }}-duration" class="mb-2 block text-sm font-semibold text-barvelio-ivory">Duración (minutos)</label>
                <input id="{{ $context }}-duration" name="duration_minutes" type="number" min="1" max="1440" step="1" required value="{{ $value('duration_minutes', $service?->duration_minutes ?? '') }}" placeholder="30" class="{{ $inputClass }} tabular-nums" @if ($submitted && $errors->has('duration_minutes')) aria-invalid="true" aria-describedby="{{ $context }}-duration-error" @endif>
                @if ($submitted) <x-input-error id="{{ $context }}-duration-error" :messages="$errors->get('duration_minutes')" class="mt-2 !text-red-200" /> @endif
            </div>
        </fieldset>
        <div class="space-y-5 border-t border-barvelio-border pt-5">
            <div>
                <label for="{{ $context }}-category" class="mb-2 block text-sm font-semibold text-barvelio-ivory">Categoría</label>
                <select id="{{ $context }}-category" name="service_category_id" class="{{ $inputClass }}" @if ($submitted && $errors->has('service_category_id')) aria-invalid="true" aria-describedby="{{ $context }}-category-error" @endif>
                    <option value="">Sin categoría</option>
                    @foreach ($serviceCategories as $category)
                        <option value="{{ $category->id }}" @selected((string) $value('service_category_id', $service?->service_category_id) === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @if ($submitted) <x-input-error id="{{ $context }}-category-error" :messages="$errors->get('service_category_id')" class="mt-2 !text-red-200" /> @endif
            </div>
            <div>
                <label for="{{ $context }}-active" class="mb-2 block text-sm font-semibold text-barvelio-ivory">Estado</label>
                <select id="{{ $context }}-active" name="active" class="{{ $inputClass }}" aria-describedby="{{ $context }}-active-help">
                    <option value="1" @selected((bool) $value('active', $service?->active ?? true))>Activo</option>
                    <option value="0" @selected(! (bool) $value('active', $service?->active ?? true))>Inactivo</option>
                </select>
                <p id="{{ $context }}-active-help" class="mt-2 text-sm leading-6 text-barvelio-subtle">Solo los servicios activos pueden ofrecerse en agenda. Desactivar no elimina el servicio ni su historial.</p>
                @if ($submitted) <x-input-error :messages="$errors->get('active')" class="mt-2 !text-red-200" /> @endif
            </div>
        </div>
        <div class="flex items-center justify-end gap-3 border-t border-barvelio-border pt-5">
            <button type="button" class="min-h-11 rounded-lg px-4 text-sm font-semibold text-barvelio-muted hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" x-on:click="hidePanel()" x-bind:disabled="saving">Cancelar</button>
            <button type="submit" form="{{ $formId }}" class="min-h-11 rounded-lg bg-barvelio-gold px-5 py-2.5 text-sm font-semibold text-barvelio-dark hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold disabled:cursor-wait disabled:opacity-60" x-bind:disabled="saving" x-text="saving ? 'Guardando…' : @js($service ? 'Guardar cambios' : 'Crear servicio')">{{ $service ? 'Guardar cambios' : 'Crear servicio' }}</button>
        </div>
    </form>
</x-form-slide-over>
