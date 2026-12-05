<x-tenant-layout :barbershop="$barbershop" role-label="Propietario" active-page="branding" :can-manage-members="true">
    @php
        $locationFields = ['country_code', 'region', 'city', 'street_address', 'latitude', 'longitude', 'google_maps_embed_url'];
        $initialBranding = [
            'primary' => $branding['primary'],
            'accent' => $branding['accent'],
            'primaryForeground' => $branding['primary_foreground'],
            'accentForeground' => $branding['accent_foreground'],
            'surface' => $branding['surface'],
            'description' => (string) ($barbershop->brand_description ?? ''),
            'bookingHeading' => $branding['booking_heading'],
            'theme' => $branding['theme'],
            'assignmentPolicy' => $barbershop->booking_assignment_policy ?? 'lowest_price',
            'shopName' => (string) $barbershop->name,
            'logoUrl' => $barbershop->brand_logo_path ? route('tenant.branding.asset', [$barbershop, 'logo']) : null,
            'coverUrl' => $barbershop->brand_cover_path ? route('tenant.branding.asset', [$barbershop, 'cover']) : null,
        ];
        foreach ($locationFields as $field) {
            $initialBranding[$field] = $barbershop->{$field};
        }
        $draftValues = [
            'primary' => old('brand_primary_color', $initialBranding['primary']),
            'accent' => old('brand_accent_color', $initialBranding['accent']),
            'description' => old('brand_description', $initialBranding['description']),
            'bookingHeading' => old('booking_heading', $initialBranding['bookingHeading']),
            'theme' => old('booking_theme', $initialBranding['theme']),
            'assignmentPolicy' => old('booking_assignment_policy', $initialBranding['assignmentPolicy']),
        ];
        foreach ($locationFields as $field) {
            $draftValues[$field] = old($field, $initialBranding[$field]);
        }
        $encodeForAttribute = fn (array $value): string => json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    @endphp

    <div class="bh-branding-editor mx-auto max-w-[90rem] space-y-5">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-barvelio-gold">Experiencia de reserva</p>
                <h1 class="mt-1 text-2xl font-bold tracking-[-0.03em] text-barvelio-ivory sm:text-3xl">Marca de {{ $barbershop->name }}</h1>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-barvelio-subtle">Edita el borrador y revisa cómo se verá en tu página pública antes de guardar.</p>
            </div>
        </header>

        @if (session('status'))
            <p role="status" aria-live="polite" class="rounded-lg border border-emerald-800 bg-emerald-950/40 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</p>
        @endif

        <form
            method="POST"
            action="{{ route('tenant.branding.update', $barbershop) }}"
            enctype="multipart/form-data"
            class="bh-branding-editor__columns"
            x-data="tenantBrandingEditor($el, JSON.parse($el.dataset.initial), JSON.parse($el.dataset.drafts))"
            data-initial="{{ $encodeForAttribute($initialBranding) }}"
            data-drafts="{{ $encodeForAttribute($draftValues) }}"
            data-location-preview-url="{{ route('tenant.branding.location-preview', $barbershop) }}"
            x-on:submit="if (!canSave) { $event.preventDefault(); statusMessage = colorError || 'Revisa el modo de color.'; statusType = 'alert'; } else { allowSubmit = true; }"
        >
            @csrf
            @method('PUT')

            <div class="bh-branding-editor__savebar" x-show="dirty" x-cloak>
                <p role="status" aria-live="polite"><strong>Cambios sin guardar</strong><span> La vista previa ya refleja tu borrador.</span></p>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" x-on:click="discard()" class="bh-branding-editor__discard">Descartar</button>
                    <button type="submit" class="bh-branding-editor__save">Guardar cambios</button>
                </div>
            </div>
            <div class="bh-branding-editor__settings">
                <section class="bh-branding-editor__section" aria-labelledby="branding-identity-heading">
                    <div class="bh-branding-editor__section-heading">
                        <div class="flex items-center gap-3"><img src="{{ asset('images/icons/brand-palette.png') }}" alt="" width="24" height="24" aria-hidden="true"><span><span class="bh-branding-editor__eyebrow">01 · Identidad visual</span><h2 id="branding-identity-heading">Colores que te representan</h2></span></div>
                        <p>El contraste del texto se adapta automáticamente.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            'primary' => ['Color principal', 'brand_primary_color'],
                        ] as $color => [$label, $field])
                            <div class="min-w-0">
                                <label for="{{ $field }}" class="mb-2 block text-sm font-semibold text-barvelio-muted">{{ $label }}</label>
                                <div class="flex min-w-0 items-center gap-3">
                                    <input type="color" :value="values.{{ $color }}" x-on:input="setColor('{{ $color }}', $event.target.value)" aria-label="Selector de {{ mb_strtolower($label) }}" class="h-12 w-14 shrink-0 cursor-pointer rounded-lg border border-barvelio-border bg-barvelio-surface-muted p-1">
                                    <input id="{{ $field }}" name="{{ $field }}" type="text" inputmode="text" pattern="#[A-Fa-f0-9]{6}" maxlength="7" required x-ref="{{ $color }}" x-model="colorDrafts.{{ $color }}" x-on:input="setColor('{{ $color }}', $event.target.value)" value="{{ $draftValues[$color] }}" class="block min-h-12 min-w-0 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" aria-describedby="{{ $field }}-help @error($field){{ $field }}-error @enderror">
                                </div>
                                <p id="{{ $field }}-help" class="mt-1 text-xs text-barvelio-subtle">Formato hexadecimal #RRGGBB</p>
                                @error($field)<p id="{{ $field }}-error" class="mt-1 text-sm text-rose-300">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    <p x-show="colorError" x-text="colorError" role="alert" class="mt-3 text-sm text-rose-300"></p>
                    <button type="button" x-on:click="resetColors()" class="mt-4 inline-flex min-h-10 items-center rounded-lg border border-barvelio-border px-3 py-2 text-sm font-semibold text-barvelio-ivory hover:bg-barvelio-surface-muted">Restablecer colores predeterminados</button>
                    <fieldset class="mt-5">
                        <legend class="mb-2 text-sm font-semibold text-barvelio-muted">Modo de la página pública</legend>
                        <div class="flex flex-wrap gap-3">
                            @foreach (['light' => 'Claro', 'dark' => 'Oscuro'] as $theme => $label)
                                <label class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-barvelio-border px-3 text-sm text-barvelio-ivory">
                                    <input type="radio" name="booking_theme" value="{{ $theme }}" x-model="values.theme" x-on:change="setTheme($event.target.value)">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <label for="booking_assignment_policy" class="mt-5 block text-sm font-semibold text-barvelio-muted">Cómo se asigna «Cualquiera»</label>
                    <select id="booking_assignment_policy" name="booking_assignment_policy" x-model="values.assignmentPolicy" class="mt-2 block min-h-12 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" aria-describedby="booking_assignment_policy-help @error('booking_assignment_policy')booking_assignment_policy-error @enderror">
                        <option value="lowest_price">Menor precio</option>
                        <option value="least_daily_appointments">Menos citas activas ese día</option>
                        <option value="stable_order">Orden estable por profesional</option>
                    </select>
                    <p id="booking_assignment_policy-help" class="mt-1 text-xs leading-5 text-barvelio-subtle">Si el cliente elige «Cualquiera», se asignará primero el profesional con menor precio efectivo. También puedes priorizar quien tenga menos citas programadas ese día o usar el orden estable por identificador. Los empates se resuelven por orden estable.</p>
                    @error('booking_assignment_policy')<p id="booking_assignment_policy-error" class="mt-1 text-sm text-rose-300">{{ $message }}</p>@enderror
                </section>

                <details class="bh-branding-editor__section" @if ($errors->hasAny(['logo', 'cover'])) open @endif>
                    <summary><span><span class="bh-branding-editor__eyebrow">02 · Imágenes</span><strong>Logo y portada</strong></span><span class="bh-branding-editor__summary-hint">PNG, JPEG o WebP</span></summary>
                    <p class="mb-4 text-sm leading-6 text-barvelio-muted">El logo admite hasta 2 MB y la portada hasta 5 MB (máximo 4096 × 4096 px). Las imágenes se conservan si no eliges un reemplazo.</p>
                    <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                        @foreach ([
                            'logo' => ['Logo', $barbershop->brand_logo_path, '2 MB'],
                            'cover' => ['Portada', $barbershop->brand_cover_path, '5 MB'],
                        ] as $field => [$label, $path, $limit])
                            <label for="{{ $field }}" class="bh-branding-editor__upload">
                                <img data-upload-preview="{{ $field }}" class="bh-branding-editor__thumbnail" :src="values.{{ $field }}Url || null" x-show="values.{{ $field }}Url" x-cloak alt="Vista previa de {{ mb_strtolower($label) }}">
                                <span class="bh-branding-editor__upload-icon" aria-hidden="true"><img src="{{ asset('images/icons/brand-editor-download.png') }}" alt="" width="24" height="24"></span>
                                <span class="font-semibold text-barvelio-ivory">{{ $label }}</span>
                                <span class="text-xs text-barvelio-subtle">{{ $limit }} · máximo 4096 × 4096 px</span>
                                <input id="{{ $field }}" name="{{ $field }}" type="file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp" x-ref="{{ $field }}" x-on:change="selectFile('{{ $field }}', $event.target.files[0])" class="sr-only" aria-describedby="{{ $field }}-selection">
                                <span class="bh-branding-editor__upload-action" x-text="values.{{ $field }}Url ? 'Sustituir imagen' : 'Seleccionar imagen'">Seleccionar imagen</span>
                                <span id="{{ $field }}-selection" class="bh-branding-editor__filename" x-text="selectedFiles.{{ $field }}?.name || (saved.{{ $field }}Url ? 'Imagen guardada' : 'Ningún archivo seleccionado')">{{ $path ? 'Imagen guardada' : 'Ningún archivo seleccionado' }}</span>
                                <span x-show="fileErrors.{{ $field }}" x-text="fileErrors.{{ $field }}" role="alert" class="text-sm text-rose-300"></span>
                                @error($field)<span class="text-sm text-rose-300">{{ $message }}</span>@enderror
                            </label>
                        @endforeach
                    </div>
                </details>

                <details class="bh-branding-editor__section" @if ($errors->hasAny(['brand_description', 'booking_heading'])) open @endif>
                    <summary><span><span class="bh-branding-editor__eyebrow">03 · Presentación</span><strong>Cuéntales quién eres</strong></span><span class="bh-branding-editor__summary-hint">Título y descripción</span></summary>
                    <label for="booking_heading" class="mb-2 mt-4 block text-sm font-semibold text-barvelio-muted">Título principal del banner</label>
                    <input id="booking_heading" name="booking_heading" type="text" maxlength="120" value="{{ $draftValues['bookingHeading'] }}" x-on:input="setBookingHeading($event.target.value)" aria-describedby="booking_heading-help @error('booking_heading')booking_heading-error @enderror" class="block min-h-12 w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                    <p id="booking_heading-help" class="mt-1 text-xs text-barvelio-subtle">Texto sencillo, hasta 120 caracteres.</p>
                    @error('booking_heading')<p id="booking_heading-error" class="mt-1 text-sm text-rose-300">{{ $message }}</p>@enderror
                    <label for="brand_description" class="mb-2 mt-4 block text-sm font-semibold text-barvelio-muted">Descripción breve</label>
                    <textarea id="brand_description" name="brand_description" rows="3" maxlength="1000" x-ref="description" x-on:input="setPresentation($event.target.value)" class="block w-full rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2.5 text-sm text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">{{ $draftValues['description'] }}</textarea>
                    @error('brand_description')<p class="mt-1 text-sm text-rose-300">{{ $message }}</p>@enderror
                </details>

                <details class="bh-branding-editor__section" @if ($errors->hasAny(['country_code', 'region', 'city', 'street_address', 'latitude', 'longitude', 'google_maps_embed_url'])) open @endif>
                    <summary><span class="bh-branding-editor__summary-label"><img src="{{ asset('images/icons/brand-editor-location.png') }}" alt="" width="24" height="24"><span><span class="bh-branding-editor__eyebrow">04 · Ubicación</span><strong>Cómo encontrarte</strong></span></span><span class="bh-branding-editor__summary-hint">Opcional</span></summary>
                    <div class="mt-4">
                        <x-barbershop-location-fields :barbershop="$barbershop" :branding-editor="true" />
                        <p data-map-preview-error x-show="mapError" x-text="mapError" role="status" class="mt-2 text-sm text-rose-300"></p>
                    </div>
                </details>

                @if ($errors->any())
                    <div role="alert" aria-live="assertive" class="rounded-lg border border-rose-900 bg-rose-950/40 px-4 py-3 text-sm text-rose-200">Revisa los campos marcados antes de guardar. Tus cambios no se aplicaron.</div>
                @endif
            </div>

            <aside class="bh-branding-editor__preview" aria-labelledby="branding-preview-heading">
                <header class="bh-branding-editor__preview-heading">
                    <div><span class="bh-branding-editor__eyebrow">Vista previa en vivo</span><h2 id="branding-preview-heading">Tu página de reservas</h2></div>
                    <button type="button" class="bh-branding-preview__control" x-ref="expandButton" x-on:click="openPreview($refs.expandedPreview)" aria-haspopup="dialog" aria-label="Ampliar vista previa"><img src="{{ asset('images/icons/brand-editor-fullscreen.png') }}" alt="" width="18" height="18"><span>Ampliar</span></button>
                </header>
                <p class="mb-3 text-sm leading-6 text-barvelio-muted">La página real con tus cambios sin guardar. Elige un tamaño para revisar cómo responde.</p>
                <div class="bh-branding-preview__controls" role="group" aria-label="Tamaño de vista previa">
                    <button type="button" class="bh-branding-preview__control" x-on:click="setPreviewMode('desktop')" :aria-pressed="previewMode === 'desktop'"><img src="{{ asset('images/icons/brand-editor-monitor.png') }}" alt="" width="18" height="18"><span>Escritorio</span></button>
                    <button type="button" class="bh-branding-preview__control" x-on:click="setPreviewMode('mobile')" :aria-pressed="previewMode === 'mobile'"><img src="{{ asset('images/icons/brand-editor-phone.png') }}" alt="" width="18" height="18"><span>Móvil</span></button>
                </div>
                <div class="bh-branding-preview__stage" :class="`bh-branding-preview__stage--${previewMode}`">
                    <iframe data-booking-preview title="Vista previa de la página pública de reservas" sandbox="allow-same-origin" srcdoc="{{ $bookingPreview }}"></iframe>
                    <iframe data-branding-preview-map title="Mapa de Google Maps" class="bh-branding-preview__map" hidden loading="lazy"></iframe>
                </div>
                <p class="mt-3 text-xs leading-5 text-barvelio-subtle">Vista segura: no ejecuta reservas, verificaciones ni solicitudes de disponibilidad.</p>
                <p x-effect="syncPreview()" x-show="statusMessage" x-cloak x-bind:role="statusType" aria-live="polite" x-text="statusMessage" class="mt-3 rounded-lg border border-barvelio-border bg-barvelio-surface-muted px-3 py-2 text-sm text-barvelio-muted"></p>

                <dialog x-ref="expandedPreview" class="bh-branding-preview__dialog" aria-labelledby="expanded-preview-heading" x-on:click.self="closePreview($refs.expandedPreview)" x-on:close="returnPreviewFocus()">
                    <div class="bh-branding-preview__dialog-header">
                        <h2 id="expanded-preview-heading" class="font-semibold text-barvelio-ivory">Vista previa ampliada</h2>
                        <button type="button" class="bh-branding-preview__control" x-on:click="closePreview($refs.expandedPreview)" aria-label="Cerrar vista previa">Cerrar</button>
                    </div>
                    <div class="bh-branding-preview__stage bh-branding-preview__stage--expanded" :class="`bh-branding-preview__stage--${previewMode}`">
                        <iframe data-booking-preview title="Vista previa ampliada de la página pública de reservas" sandbox="allow-same-origin" srcdoc="{{ $bookingPreview }}"></iframe>
                    <iframe data-branding-preview-map title="Mapa de Google Maps" class="bh-branding-preview__map" hidden loading="lazy"></iframe>
                    </div>
                </dialog>
            </aside>

            <noscript><div class="bh-branding-editor__savebar"><p><strong>Guarda tus cambios</strong></p><button type="submit" class="bh-branding-editor__save">Guardar cambios</button></div></noscript>
        </form>
    </div>
</x-tenant-layout>
