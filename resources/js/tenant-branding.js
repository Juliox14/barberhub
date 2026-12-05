const COLOR_PATTERN = /^#[0-9A-Fa-f]{6}$/;
const DEFAULT_COLORS = { primary: '#496C35', accent: '#B8885A' };
const LOCATION_FIELDS = ['country_code', 'region', 'city', 'street_address', 'latitude', 'longitude', 'google_maps_embed_url'];
const THEME_PALETTES = {
    light: { surface: '#F8F7F4', text: '#191814', muted: '#55534D', subtle: '#66635C', border: '#77746D' },
    dark: { surface: '#151411', text: '#F7F3EB', muted: '#D0C9BD', subtle: '#C3BCAE', border: '#77736B' },
};

function canonicalColor(color) {
    return typeof color === 'string' && COLOR_PATTERN.test(color) ? color.toUpperCase() : null;
}

function luminance(color) {
    const channels = [1, 3, 5].map((offset) => Number.parseInt(color.slice(offset, offset + 2), 16) / 255);
    const [red, green, blue] = channels.map((channel) => channel <= 0.04045
        ? channel / 12.92
        : ((channel + 0.055) / 1.055) ** 2.4);

    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

function contrastRatio(first, second) {
    const firstLuminance = luminance(first);
    const secondLuminance = luminance(second);

    return (Math.max(firstLuminance, secondLuminance) + 0.05)
        / (Math.min(firstLuminance, secondLuminance) + 0.05);
}

function mixColors(foreground, background, amount) {
    const channels = [1, 3, 5].map((offset) => {
        const front = Number.parseInt(foreground.slice(offset, offset + 2), 16);
        const back = Number.parseInt(background.slice(offset, offset + 2), 16);
        return Math.round(front * amount + back * (1 - amount)).toString(16).padStart(2, '0');
    });

    return `#${channels.join('')}`.toUpperCase();
}

function primaryTextColor(color, theme) {
    const palette = THEME_PALETTES[theme] ?? THEME_PALETTES.light;
    const tintedSurface = mixColors(color, palette.surface, 0.12);

    return contrastRatio(color, palette.surface) >= 4.5 && contrastRatio(color, tintedSurface) >= 4.5
        ? color
        : palette.text;
}

function primaryPassesContrast(color, theme) {
    const palette = THEME_PALETTES[theme] ?? THEME_PALETTES.light;
    const tintedSurface = mixColors(color, palette.surface, 0.12);
    const foreground = readableForeground(color);
    const primaryText = primaryTextColor(color, theme);

    return contrastRatio(foreground, color) >= 4.5
        && contrastRatio(primaryText, palette.surface) >= 4.5
        && contrastRatio(primaryText, tintedSurface) >= 4.5;
}

export function readableForeground(color) {
    const canonical = canonicalColor(color);
    if (!canonical) {
        return '#000000';
    }

    const backgroundLuminance = luminance(canonical);
    const blackContrast = (backgroundLuminance + 0.05) / 0.05;
    const whiteContrast = 1.05 / (backgroundLuminance + 0.05);

    return blackContrast >= whiteContrast ? '#000000' : '#FFFFFF';
}

export function createTenantBrandingEditor({
    root = null,
    initial,
    drafts = {},
    createObjectURL = (file) => URL.createObjectURL(file),
    revokeObjectURL = (url) => URL.revokeObjectURL(url),
    windowObject = root?.ownerDocument?.defaultView ?? globalThis.window,
}) {
    const saved = {
        ...initial,
        bookingHeading: initial.bookingHeading ?? 'Tu próxima cita, a tu manera.',
        theme: initial.theme ?? 'light',
        primaryText: initial.primaryText ?? primaryTextColor(initial.primary, initial.theme ?? 'light'),
        assignmentPolicy: initial.assignmentPolicy ?? 'lowest_price',
    };
    const values = {
        ...saved,
        description: drafts.description ?? initial.description,
        bookingHeading: drafts.bookingHeading ?? saved.bookingHeading,
        theme: drafts.theme ?? saved.theme,
        assignmentPolicy: drafts.assignmentPolicy ?? saved.assignmentPolicy,
    };
    const colorDrafts = {
        primary: drafts.primary ?? initial.primary,
        accent: drafts.accent ?? initial.accent,
    };
    for (const field of LOCATION_FIELDS) {
        values[field] = drafts[field] ?? initial[field] ?? '';
    }
    for (const colorName of Object.keys(DEFAULT_COLORS)) {
        const canonical = canonicalColor(colorDrafts[colorName]);
        if (canonical) {
            values[colorName] = canonical;
            values[`${colorName}Foreground`] = readableForeground(canonical);
        }
    }
    values.primaryText = primaryTextColor(values.primary, values.theme);
    const selectedFiles = { logo: null, cover: null };
    const objectUrls = { logo: null, cover: null };
    let navigationConfirmed = false;
    let beforeUnloadListener = null;
    let navigationListener = null;
    let mapRevision = 0;
    let mapTimer;
    let mapController;
    let layoutRequest;
    let layoutQueued = false;
    let disposed = false;
    const previewBindings = new Map();
    const previewLoadHandlers = new Map();
    const imageRevisions = { logo: 0, cover: 0 };
    const pendingImages = new Set();

    function releasePreview(field) {
        if (objectUrls[field]) {
            revokeObjectURL(objectUrls[field]);
            objectUrls[field] = null;
        }
    }

    function formFrames() {
        return root?.querySelectorAll('[data-booking-preview]') ?? [];
    }

    const editor = {
        saved,
        values,
        colorDrafts,
        selectedFiles,
        previewMode: 'desktop',
        statusMessage: '',
        statusType: 'status',
        allowSubmit: false,
        colorError: '',
        fileErrors: { logo: '', cover: '' },
        mapError: '',
        mapLoading: false,
        locationHtml: null,

        init() {
            this.resizeHandler = () => this.queueLayout();
            windowObject?.addEventListener('resize', this.resizeHandler);
            for (const frame of formFrames()) {
                const loadHandler = () => this.observePreview(frame);
                previewLoadHandlers.set(frame, loadHandler);
                frame.addEventListener('load', loadHandler);
                this.observePreview(frame);
            }
            if (LOCATION_FIELDS.some((field) => String(this.values[field] ?? '') !== String(this.saved[field] ?? ''))) {
                this.scheduleLocation();
            }
        },

        queueLayout() {
            if (disposed || !windowObject) {
                return;
            }
            if (layoutRequest) {
                layoutQueued = true;
                return;
            }
            layoutRequest = windowObject.requestAnimationFrame(() => {
                layoutRequest = null;
                this.syncPreview();
                if (layoutQueued) {
                    layoutQueued = false;
                    this.queueLayout();
                }
            });
        },

        observePreview(frame) {
            const document = frame.contentDocument;
            if (!document?.body) return;
            const currentBinding = previewBindings.get(frame);
            if (currentBinding?.document === document) {
                this.syncPreview();
                return;
            }
            if (currentBinding) {
                currentBinding.observer.disconnect();
                currentBinding.document.removeEventListener('load', currentBinding.layoutHandler, true);
                currentBinding.document.removeEventListener('scroll', currentBinding.layoutHandler, true);
            }
            const observer = new windowObject.ResizeObserver(() => this.queueLayout());
            observer.observe(document.body);
            const layoutHandler = () => this.queueLayout();
            document.addEventListener('load', layoutHandler, true);
            document.addEventListener('scroll', layoutHandler, true);
            previewBindings.set(frame, { document, observer, layoutHandler });
            document.fonts.ready.then(() => {
                if (previewBindings.get(frame)?.document === document) this.queueLayout();
            });
            this.syncPreview();
        },

        scheduleLocation() {
            const revision = ++mapRevision;
            windowObject.clearTimeout(mapTimer);
            mapController?.abort();
            this.mapError = '';
            this.mapLoading = true;
            for (const map of root?.querySelectorAll('[data-branding-preview-map]') ?? []) {
                map.hidden = true;
                map.removeAttribute('src');
            }
            mapTimer = windowObject.setTimeout(() => this.refreshLocation(revision), 250);
        },

        async refreshLocation(revision) {
            if (!root?.dataset.locationPreviewUrl || disposed) return;
            mapController = new AbortController();
            mapTimer = null;
            const fields = Object.fromEntries(LOCATION_FIELDS.map((field) => [field, this.values[field] ?? '']));
            try {
                const response = await windowObject.fetch(root.dataset.locationPreviewUrl, {
                    method: 'POST', credentials: 'same-origin', signal: mapController.signal,
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': root.querySelector('[name="_token"]').value },
                    body: JSON.stringify(fields),
                });
                const result = await response.json();
                if (revision !== mapRevision || disposed) return;
                this.mapLoading = false;
                if (!response.ok) {
                    this.mapError = Object.values(result.errors ?? {}).flat()[0] || 'No se pudo validar el mapa. Intenta nuevamente.';
                    this.locationHtml = null;
                    return;
                }
                this.locationHtml = result.html;
                this.mapError = '';
                this.syncPreview();
            } catch (error) {
                if (error.name !== 'AbortError' && revision === mapRevision && !disposed) {
                    this.mapLoading = false;
                    this.mapError = 'No se pudo actualizar el mapa. Revisa tu conexión y modifica la ubicación para reintentar.';
                }
            }
        },

        get dirty() {
            return Object.keys(DEFAULT_COLORS).some((field) => this.colorDrafts[field] !== this.saved[field])
                || this.values.description !== this.saved.description
                || this.values.bookingHeading !== this.saved.bookingHeading
                || this.values.theme !== this.saved.theme
                || this.values.assignmentPolicy !== this.saved.assignmentPolicy
                || LOCATION_FIELDS.some((field) => String(this.values[field] ?? '') !== String(this.saved[field] ?? ''))
                || Object.values(this.selectedFiles).some((file) => file !== null);
        },

        get preview() {
            return this.values;
        },

        get previewWidth() {
            return this.previewMode === 'mobile' ? '390px' : '1280px';
        },

        get canSave() {
            return Boolean(canonicalColor(this.colorDrafts.primary)) && !this.colorError;
        },

        updateForeground(colorName) {
            const foregroundName = `${colorName}Foreground`;
            this.values[foregroundName] = readableForeground(this.values[colorName]);
            if (colorName === 'primary') {
                this.values.primaryText = primaryTextColor(this.values.primary, this.values.theme);
            }
        },

        validatePrimaryContrast() {
            const color = canonicalColor(this.colorDrafts.primary);
            this.colorError = color && !primaryPassesContrast(color, this.values.theme)
                ? 'El color principal no tiene contraste suficiente para el modo seleccionado. Elige otro color para cumplir WCAG AA.'
                : '';
            return !this.colorError;
        },

        setTheme(theme) {
            if (Object.hasOwn(THEME_PALETTES, theme)) {
                this.values.theme = theme;
                this.values.primaryText = primaryTextColor(this.values.primary, theme);
                this.validatePrimaryContrast();
            }
        },

        setColor(colorName, value) {
            if (!Object.hasOwn(DEFAULT_COLORS, colorName)) {
                return;
            }

            this.colorDrafts[colorName] = value;
            const canonical = canonicalColor(value);
            if (!canonical) {
                this.statusMessage = 'Completa el color con el formato #RRGGBB antes de guardar.';
                this.statusType = 'alert';
                return;
            }

            this.values[colorName] = canonical;
            this.updateForeground(colorName);
            if (colorName === 'primary') this.validatePrimaryContrast();
            this.statusMessage = this.colorError;
            this.statusType = this.colorError ? 'alert' : 'status';
        },

        setPresentation(description) {
            this.values.description = description;
        },

        setBookingHeading(heading) {
            this.values.bookingHeading = heading;
        },

        setDraft(field, value) {
            if (!LOCATION_FIELDS.includes(field)) {
                return;
            }
            this.values[field] = value;
            if (root && windowObject) this.scheduleLocation();
        },

        setPreviewMode(mode) {
            if (mode === 'mobile' || mode === 'desktop') {
                this.previewMode = mode;
            }
        },

        selectFile(field, file) {
            if (!Object.hasOwn(this.selectedFiles, field)) {
                return;
            }

            const revision = ++imageRevisions[field];
            this.fileErrors[field] = '';
            const apply = (url) => {
                releasePreview(field);
                this.selectedFiles[field] = file ?? null;
                objectUrls[field] = url;
                this.values[`${field}Url`] = url ?? this.saved[`${field}Url`];
            };
            if (!file) {
                apply(null);
                return;
            }
            const fail = () => {
                if (revision !== imageRevisions[field]) return;
                this.fileErrors[field] = 'Selecciona una imagen PNG, JPEG o WebP válida de hasta ' + (field === 'logo' ? '2' : '5') + ' MB y 4096 × 4096 px.';
                this.selectedFiles[field] = null;
                releasePreview(field);
                this.values[`${field}Url`] = this.saved[`${field}Url`];
                const input = root?.querySelector(`[name="${field}"]`);
                if (input) input.value = '';
            };
            if (root && (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > (field === 'logo' ? 2 : 5) * 1024 * 1024)) {
                fail();
                return;
            }
            const url = createObjectURL(file);
            if (!root) {
                apply(url);
                return;
            }
            this.selectedFiles[field] = file;
            pendingImages.add(url);
            const image = new windowObject.Image();
            image.onload = () => {
                if (!pendingImages.delete(url)) return;
                if (revision !== imageRevisions[field] || disposed) {
                    revokeObjectURL(url);
                } else if (image.naturalWidth > 4096 || image.naturalHeight > 4096) {
                    revokeObjectURL(url);
                    fail();
                } else {
                    apply(url);
                    this.queueLayout();
                }
            };
            image.onerror = () => { if (pendingImages.delete(url)) { revokeObjectURL(url); fail(); } };
            image.src = url;
        },

        syncPreview() {
            const width = this.previewMode === 'mobile' ? 390 : 1280;
            const description = this.values.description || this.values.shopName;
            const addressParts = [this.values.street_address, this.values.city, this.values.region];
            const country = root?.querySelector('#country_code');
            const countryName = country?.selectedOptions?.[0]?.textContent;
            if (countryName && country.value) {
                addressParts.push(countryName.trim());
            }
            const address = addressParts.map((part) => String(part ?? '').trim()).filter(Boolean).join(', ');

            for (const frame of formFrames()) {
                const document = frame.contentDocument;
                if (!document?.body) {
                    continue;
                }

                if (this.locationHtml && frame.dataset.locationHtml !== this.locationHtml) {
                    const parsed = new windowObject.DOMParser().parseFromString(this.locationHtml, 'text/html');
                    const section = parsed.querySelector('[data-branding-preview-location]');
                    const current = document.querySelector('[data-branding-preview-location]');
                    if (section && current) current.replaceWith(document.importNode(section, true));
                    frame.dataset.locationHtml = this.locationHtml;
                }
                const wizard = document.querySelector('[data-booking-wizard]');
                if (wizard) {
                    if (width <= 1023) {
                        wizard.dataset.wizardEnhanced = 'true';
                        wizard.dataset.wizardStep = '1';
                    } else {
                        delete wizard.dataset.wizardEnhanced;
                    }
                    const fallback = wizard.querySelector('[data-wizard-fallback]');
                    if (fallback) fallback.hidden = width <= 1023;
                    const next = wizard.querySelector('[data-wizard-next]');
                    if (next) { next.hidden = width > 1023; next.disabled = true; }
                }
                const palette = THEME_PALETTES[this.values.theme] ?? THEME_PALETTES.light;
                document.body.dataset.theme = this.values.theme;
                document.body.style.colorScheme = this.values.theme;
                document.body.style.setProperty('--bh-brand-surface', palette.surface);
                document.body.style.setProperty('--bh-canvas', palette.text);
                document.body.style.setProperty('--bh-foreground', palette.surface);
                document.body.style.setProperty('--bh-subtle', palette.subtle);
                document.body.style.setProperty('--bh-muted', palette.muted);
                document.body.style.setProperty('--bh-border', palette.border);
                document.body.style.setProperty('--bh-brand-primary', this.values.primary);
                document.body.style.setProperty('--bh-brand-primary-ink', this.values.primaryForeground);
                document.body.style.setProperty('--bh-brand-primary-text', primaryTextColor(this.values.primary, this.values.theme));
                document.body.style.setProperty('--bh-brand-accent', this.values.accent);
                document.body.style.setProperty('--bh-brand-accent-ink', this.values.accentForeground);
                const descriptionElement = document.querySelector('[data-branding-preview-description]');
                if (descriptionElement) {
                    descriptionElement.textContent = description;
                }
                const bookingHeading = document.querySelector('[data-branding-preview-heading]');
                if (bookingHeading) {
                    bookingHeading.textContent = this.values.bookingHeading;
                }
                const shopName = document.querySelector('[data-branding-preview-shop-name]');
                if (shopName) {
                    shopName.textContent = this.values.shopName;
                }
                for (const image of document.querySelectorAll('[data-branding-preview-logo]')) {
                    if (this.values.logoUrl) {
                        if (image.getAttribute('src') !== this.values.logoUrl) image.src = this.values.logoUrl;
                        image.hidden = false;
                    } else {
                        image.removeAttribute('src');
                        image.hidden = true;
                    }
                }
                for (const fallback of document.querySelectorAll('[data-branding-preview-logo-fallback]')) {
                    fallback.hidden = Boolean(this.values.logoUrl);
                }
                const cover = document.querySelector('[data-branding-preview-cover]');
                if (cover) {
                    if (this.values.coverUrl) {
                        if (cover.getAttribute('src') !== this.values.coverUrl) cover.src = this.values.coverUrl;
                        cover.hidden = false;
                    } else {
                        cover.removeAttribute('src');
                        cover.hidden = true;
                    }
                }
                const addressElement = document.querySelector('[data-branding-preview-address]');
                if (addressElement) {
                    addressElement.textContent = address;
                    addressElement.hidden = address === '';
                }

                const stage = frame.closest('.bh-branding-preview__stage');
                const stageWidth = stage?.clientWidth ?? width;
                const scale = Math.min(1, stageWidth / width);
                if (!stageWidth) continue;
                frame.style.width = `${width}px`;
                const height = this.previewMode === 'mobile' ? 844 : 900;
                frame.style.height = `${height}px`;
                const offset = Math.max(0, (stageWidth - width * scale) / 2);
                frame.style.transform = `translateX(${offset}px) scale(${scale})`;
                if (stage) {
                    stage.style.height = `${Math.ceil(height * scale)}px`;
                    const slot = document.querySelector('[data-branding-preview-map-slot]');
                    const map = stage.querySelector('[data-branding-preview-map]');
                    const url = slot?.dataset.mapSrc;
                    const visible = Boolean(url && !slot.hidden && !this.mapError && !this.mapLoading);
                    if (map) {
                        map.hidden = !visible;
                        if (visible) {
                            const bounds = slot.getBoundingClientRect();
                            map.referrerPolicy = slot.dataset.mapReferrer;
                            map.title = slot.dataset.mapTitle;
                            if (map.getAttribute('src') !== url) map.src = url;
                            Object.assign(map.style, {
                                left: `${offset + bounds.left * scale}px`, top: `${bounds.top * scale}px`,
                                width: `${bounds.width}px`, height: `${bounds.height}px`, transform: `scale(${scale})`,
                            });
                        } else {
                            map.removeAttribute('src');
                        }
                    }
                }
            }
        },

        openPreview(dialog) {
            if (dialog && !dialog.open) {
                dialog.showModal();
                this.syncPreview();
            }
        },

        closePreview(dialog) {
            if (dialog?.open) {
                dialog.close();
            }
        },

        returnPreviewFocus() {
            root?.querySelector('[aria-haspopup="dialog"]')?.focus();
        },

        resetColors() {
            for (const colorName of Object.keys(DEFAULT_COLORS)) {
                this.values[colorName] = DEFAULT_COLORS[colorName];
                this.colorDrafts[colorName] = DEFAULT_COLORS[colorName];
                this.updateForeground(colorName);
            }
            this.validatePrimaryContrast();
            this.statusMessage = this.colorError || 'Colores predeterminados aplicados al borrador. Guarda para conservarlos.';
            this.statusType = this.colorError ? 'alert' : 'status';
        },

        discard() {
            pendingImages.forEach((url) => revokeObjectURL(url));
            pendingImages.clear();
            for (const field of Object.keys(this.selectedFiles)) {
                imageRevisions[field]++;
                releasePreview(field);
                this.selectedFiles[field] = null;
                this.values[`${field}Url`] = this.saved[`${field}Url`];
                const input = root?.querySelector(`[name="${field}"]`);
                if (input) {
                    input.value = '';
                }
            }

            Object.assign(this.values, this.saved);
            this.colorDrafts.primary = this.saved.primary;
            this.colorDrafts.accent = this.saved.accent;
            this.colorError = '';
            const descriptionInput = root?.querySelector('[name="brand_description"]');
            if (descriptionInput) {
                descriptionInput.value = this.saved.description;
            }
            const headingInput = root?.querySelector('[name="booking_heading"]');
            if (headingInput) {
                headingInput.value = this.saved.bookingHeading;
            }
            for (const field of LOCATION_FIELDS) {
                const input = root?.querySelector(`[name="${field}"]`);
                if (input) {
                    input.value = this.saved[field] ?? '';
                }
            }
            const themeInput = root?.querySelector(`[name="booking_theme"][value="${this.saved.theme}"]`);
            if (themeInput) themeInput.checked = true;
            const assignmentPolicyInput = root?.querySelector('[name="booking_assignment_policy"]');
            if (assignmentPolicyInput) assignmentPolicyInput.value = this.saved.assignmentPolicy;
            for (const colorName of Object.keys(DEFAULT_COLORS)) {
                const input = root?.querySelector(`[name="brand_${colorName === 'primary' ? 'primary' : 'accent'}_color"]`);
                if (input) {
                    input.value = this.saved[colorName];
                }
            }
            this.fileErrors = { logo: '', cover: '' };
            if (root && windowObject) this.scheduleLocation();
            this.statusMessage = 'Se descartaron los cambios sin guardar.';
            this.statusType = 'status';
        },

        dispose() {
            disposed = true;
            mapRevision++;
            mapController?.abort();
            windowObject?.clearTimeout(mapTimer);
            windowObject?.cancelAnimationFrame(layoutRequest);
            layoutQueued = false;
            for (const [frame, loadHandler] of previewLoadHandlers) {
                frame.removeEventListener('load', loadHandler);
            }
            previewLoadHandlers.clear();
            for (const { document, observer, layoutHandler } of previewBindings.values()) {
                observer.disconnect();
                document.removeEventListener('load', layoutHandler, true);
                document.removeEventListener('scroll', layoutHandler, true);
            }
            previewBindings.clear();
            pendingImages.forEach((url) => revokeObjectURL(url));
            pendingImages.clear();
            windowObject?.removeEventListener('resize', this.resizeHandler);
            for (const field of Object.keys(this.selectedFiles)) {
                imageRevisions[field]++;
                releasePreview(field);
                this.selectedFiles[field] = null;
            }
            if (root && windowObject) {
                windowObject.removeEventListener('beforeunload', beforeUnloadListener);
                root.ownerDocument.removeEventListener('click', navigationListener, true);
            }
        },

        handleBeforeUnload(event) {
            if (!this.dirty || this.allowSubmit || navigationConfirmed) {
                return;
            }
            event.preventDefault();
            event.returnValue = '';
        },

        handleNavigation(event) {
            if (!this.dirty || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            const link = event.target.closest?.('a[href]');
            if (!link || (link.target && link.target.toLowerCase() !== '_self') || link.hasAttribute('download')) {
                return;
            }
            if (!windowObject.confirm('Tienes cambios sin guardar. ¿Quieres salir sin guardar?')) {
                event.preventDefault();
                event.stopPropagation();
                return;
            }
            navigationConfirmed = true;
        },

        destroy() {
            this.dispose();
        },
    };

    if (root && windowObject) {
        beforeUnloadListener = (event) => editor.handleBeforeUnload(event);
        navigationListener = (event) => editor.handleNavigation(event);
        windowObject.addEventListener('beforeunload', beforeUnloadListener);
        root.ownerDocument.addEventListener('click', navigationListener, true);
    }

    editor.validatePrimaryContrast();

    return editor;
}
