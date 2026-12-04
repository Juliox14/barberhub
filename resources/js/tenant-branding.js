const COLOR_PATTERN = /^#[0-9A-Fa-f]{6}$/;
const DEFAULT_COLORS = { primary: '#496C35', accent: '#B8885A' };
const LOCATION_FIELDS = ['country_code', 'region', 'city', 'street_address', 'latitude', 'longitude', 'google_maps_embed_url'];

function canonicalColor(color) {
    return typeof color === 'string' && COLOR_PATTERN.test(color) ? color.toUpperCase() : null;
}

export function readableForeground(color) {
    const canonical = canonicalColor(color);
    if (!canonical) {
        return '#000000';
    }

    const channels = [1, 3, 5].map((offset) => Number.parseInt(canonical.slice(offset, offset + 2), 16) / 255);
    const [red, green, blue] = channels.map((channel) => channel <= 0.04045
        ? channel / 12.92
        : ((channel + 0.055) / 1.055) ** 2.4);
    const luminance = 0.2126 * red + 0.7152 * green + 0.0722 * blue;
    const blackContrast = (luminance + 0.05) / 0.05;
    const whiteContrast = 1.05 / (luminance + 0.05);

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
    const saved = { ...initial };
    const values = { ...initial, description: drafts.description ?? initial.description };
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
    const selectedFiles = { logo: null, cover: null };
    const objectUrls = { logo: null, cover: null };
    let navigationConfirmed = false;
    let beforeUnloadListener = null;
    let navigationListener = null;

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

        get dirty() {
            return Object.keys(DEFAULT_COLORS).some((field) => this.colorDrafts[field] !== this.saved[field])
                || this.values.description !== this.saved.description
                || LOCATION_FIELDS.some((field) => String(this.values[field] ?? '') !== String(this.saved[field] ?? ''))
                || Object.values(this.selectedFiles).some((file) => file !== null);
        },

        get preview() {
            return this.values;
        },

        get previewWidth() {
            return this.previewMode === 'mobile' ? '390px' : '1280px';
        },

        updateForeground(colorName) {
            const foregroundName = `${colorName}Foreground`;
            this.values[foregroundName] = readableForeground(this.values[colorName]);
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
            this.statusMessage = '';
        },

        setPresentation(description) {
            this.values.description = description;
        },

        setDraft(field, value) {
            if (!LOCATION_FIELDS.includes(field)) {
                return;
            }
            this.values[field] = value;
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

            releasePreview(field);
            this.selectedFiles[field] = file ?? null;
            objectUrls[field] = file ? createObjectURL(file) : null;
            this.values[`${field}Url`] = objectUrls[field] ?? this.saved[`${field}Url`];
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

                document.body.style.setProperty('--bh-brand-primary', this.values.primary);
                document.body.style.setProperty('--bh-brand-primary-ink', this.values.primaryForeground);
                document.body.style.setProperty('--bh-brand-accent', this.values.accent);
                document.body.style.setProperty('--bh-brand-accent-ink', this.values.accentForeground);
                const descriptionElement = document.querySelector('[data-branding-preview-description]');
                if (descriptionElement) {
                    descriptionElement.textContent = description;
                }
                const shopName = document.querySelector('[data-branding-preview-shop-name]');
                if (shopName) {
                    shopName.textContent = this.values.shopName;
                }
                for (const image of document.querySelectorAll('[data-branding-preview-logo]')) {
                    if (this.values.logoUrl) {
                        image.src = this.values.logoUrl;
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
                        cover.src = this.values.coverUrl;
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
                frame.style.width = `${width}px`;
                frame.style.height = `${document.documentElement.scrollHeight}px`;
                frame.style.transform = `scale(${scale})`;
                if (stage) {
                    stage.style.height = `${Math.ceil(document.documentElement.scrollHeight * scale)}px`;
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
            this.statusMessage = 'Colores predeterminados aplicados al borrador. Guarda para conservarlos.';
            this.statusType = 'status';
        },

        discard() {
            for (const field of Object.keys(this.selectedFiles)) {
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
            const descriptionInput = root?.querySelector('[name="brand_description"]');
            if (descriptionInput) {
                descriptionInput.value = this.saved.description;
            }
            for (const field of LOCATION_FIELDS) {
                const input = root?.querySelector(`[name="${field}"]`);
                if (input) {
                    input.value = this.saved[field] ?? '';
                }
            }
            for (const colorName of Object.keys(DEFAULT_COLORS)) {
                const input = root?.querySelector(`[name="brand_${colorName === 'primary' ? 'primary' : 'accent'}_color"]`);
                if (input) {
                    input.value = this.saved[colorName];
                }
            }
            this.statusMessage = 'Se descartaron los cambios sin guardar.';
            this.statusType = 'status';
        },

        dispose() {
            for (const field of Object.keys(this.selectedFiles)) {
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

    return editor;
}
