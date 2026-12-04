@php
    $categoryContext = is_string(old('form_context')) ? old('form_context') : '';
    $categoryErrors = str_starts_with($categoryContext, 'category-') && $errors->any();
    $iconButton = 'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-barvelio-muted hover:bg-barvelio-surface-muted hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold disabled:cursor-not-allowed disabled:opacity-30';
@endphp
<x-form-slide-over id="service-categories" title="Administrar categorías" description="Organiza el catálogo sin salir de Servicios." :open="$categoryErrors || session('categories_open', false)">
    <div class="space-y-6">
        @if ($categoryErrors)
            <div role="alert" class="rounded-lg border border-red-400/30 bg-red-400/5 p-4 text-sm text-red-200">
                <p class="font-semibold">No se guardó la categoría. Revisa el nombre e intenta nuevamente.</p>
                <x-input-error :messages="$errors->get('name')" class="mt-2 !text-red-200" />
            </div>
        @endif
        @if (session('categories_open') && session('status'))
            <p role="status" class="text-sm leading-6 text-emerald-200">{{ session('status') }}</p>
        @endif
        <form method="POST" action="{{ route('tenant.service-categories.store', $barbershop) }}" class="space-y-3" x-data="{ saving: false }" x-on:submit="saving = true" x-bind:aria-busy="saving">
            @csrf
            <input type="hidden" name="form_context" value="category-create">
            <label for="category-name" class="block text-sm font-semibold text-barvelio-ivory">Nueva categoría</label>
            <div class="flex items-start gap-2">
                <input id="category-name" name="name" type="text" value="{{ $categoryContext === 'category-create' ? old('name') : '' }}" required maxlength="255" class="{{ $filterInput }} min-w-0 flex-1" placeholder="Ej. Cortes" @if ($categoryContext === 'category-create' && $errors->has('name')) aria-invalid="true" @endif>
                <button type="submit" class="{{ $primary }} disabled:cursor-wait disabled:opacity-60" x-bind:disabled="saving"><x-ui.icon name="add" :size="16" /><span x-text="saving ? 'Creando…' : 'Crear'">Crear</span><span class="sr-only"> categoría</span></button>
            </div>
        </form>
        <section aria-labelledby="categories-list-heading" class="border-t border-barvelio-border pt-5">
            <h3 id="categories-list-heading" class="text-sm font-semibold text-barvelio-ivory">Categorías del catálogo</h3>
            <p class="mt-1 text-sm leading-6 text-barvelio-subtle">Usa las flechas para cambiar el orden. También funcionan con teclado.</p>
            @if ($serviceCategories->isNotEmpty())
                <ol class="mt-4 divide-y divide-barvelio-border">
                    @foreach ($serviceCategories as $category)
                        <li class="py-4" x-data="{ editing: @js($categoryContext === 'category-'.$category->id), confirming: false }" data-category-row>
                            <div class="flex items-center gap-2">
                                <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                                    <template x-if="!editing">
                                        <div class="flex min-w-0 flex-1 items-center justify-between gap-2">
                                            <span class="break-words text-sm font-medium text-barvelio-ivory">{{ $category->name }}</span>
                                            <button type="button" class="{{ $iconButton }}" aria-label="Editar categoría {{ $category->name }}" title="Editar nombre" x-on:click="const row = $el.closest('li'); editing = true; $nextTick(() => row.querySelector('input[name=name]').focus())"><x-ui.icon name="edit" :size="16" /></button>
                                        </div>
                                    </template>
                                    <template x-if="editing">
                                        <form method="POST" action="{{ route('tenant.service-categories.update', [$barbershop, $category]) }}" class="w-full space-y-2" x-data="{ saving: false }" x-on:submit="saving = true">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="form_context" value="category-{{ $category->id }}">
                                            <label for="category-{{ $category->id }}" class="sr-only">Nombre de la categoría</label>
                                            <input id="category-{{ $category->id }}" name="name" type="text" value="{{ $categoryContext === 'category-'.$category->id ? old('name', $category->name) : $category->name }}" required maxlength="255" class="{{ $filterInput }}" @if ($categoryContext === 'category-'.$category->id && $errors->has('name')) aria-invalid="true" @endif>
                                            <div class="flex flex-wrap gap-2">
                                                <button type="submit" class="min-h-11 rounded-lg px-3 text-sm font-semibold text-barvelio-gold-soft hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold disabled:opacity-60" x-bind:disabled="saving" x-text="saving ? 'Guardando…' : 'Guardar nombre'">Guardar nombre</button>
                                                <button type="button" class="min-h-11 rounded-lg px-3 text-sm text-barvelio-muted hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" x-on:click="const row = $el.closest('li'); editing = false; $nextTick(() => row.querySelector('[title=\'Editar nombre\']').focus())">Cancelar</button>
                                            </div>
                                        </form>
                                    </template>
                                </div>
                                <template x-if="!editing">
                                <div class="flex shrink-0">
                                    @foreach (['up' => 'Subir', 'down' => 'Bajar'] as $direction => $label)
                                        <form method="POST" action="{{ route('tenant.service-categories.move-'.$direction, [$barbershop, $category]) }}" x-data="{ saving: false }" x-on:submit="saving = true">
                                            @csrf
                                            <input type="hidden" name="form_context" value="category-order">
                                            <button type="submit" class="{{ $iconButton }}" aria-label="{{ $label }} {{ $category->name }}" title="{{ $label }}" @disabled(($direction === 'up' && $loop->parent->first) || ($direction === 'down' && $loop->parent->last)) x-bind:disabled="saving || @js(($direction === 'up' && $loop->parent->first) || ($direction === 'down' && $loop->parent->last))"><x-ui.icon name="arrow-right" :size="16" :class="$direction === 'up' ? '-rotate-90' : 'rotate-90'" /></button>
                                        </form>
                                    @endforeach
                                    <button type="button" class="{{ $iconButton }} hover:text-red-200" aria-label="Eliminar categoría {{ $category->name }}" title="Eliminar categoría" x-on:click="const row = $el.closest('li'); confirming = !confirming; if (confirming) { $nextTick(() => row.querySelector('[data-cancel-delete]').focus()); }" x-bind:aria-expanded="confirming"><x-ui.icon name="trash" :size="16" /></button>
                                </div>
                                </template>
                            </div>
                            <template x-if="confirming">
                                <div class="mt-3 rounded-lg border border-red-400/30 bg-red-400/5 p-4">
                                    <p class="text-sm font-semibold text-barvelio-ivory">¿Eliminar {{ $category->name }}?</p>
                                    <p class="mt-1 text-sm leading-6 text-barvelio-muted">Los servicios se conservarán y quedarán sin categoría. Esta acción no se puede deshacer.</p>
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <button type="button" data-cancel-delete class="{{ $secondary }}" x-on:click="$el.closest('li').querySelector('[title=\'Eliminar categoría\']').focus(); confirming = false">Cancelar</button>
                                        <form method="POST" action="{{ route('tenant.service-categories.destroy', [$barbershop, $category]) }}" x-data="{ saving: false }" x-on:submit="saving = true">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="form_context" value="category-delete">
                                            <button type="submit" class="min-h-11 rounded-lg bg-red-200 px-4 py-2.5 text-sm font-semibold text-barvelio-dark hover:bg-red-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-200 disabled:opacity-60" x-bind:disabled="saving" x-text="saving ? 'Eliminando…' : 'Sí, eliminar categoría'">Sí, eliminar categoría</button>
                                        </form>
                                    </div>
                                </div>
                            </template>
                        </li>
                    @endforeach
                </ol>
            @else
                <div class="py-10 text-center">
                    <x-ui.icon name="categories" :size="32" class="text-barvelio-subtle" />
                    <p class="mt-3 font-semibold text-barvelio-ivory">Todavía no hay categorías.</p>
                    <p class="mt-2 text-sm leading-6 text-barvelio-muted">Crea una arriba para agrupar tus servicios. Los servicios sin categoría siguen disponibles.</p>
                </div>
            @endif
        </section>
    </div>
    <x-slot:footer>
        <button type="button" class="{{ $secondary }}" x-on:click="hidePanel()">Volver al catálogo</button>
    </x-slot:footer>
</x-form-slide-over>
