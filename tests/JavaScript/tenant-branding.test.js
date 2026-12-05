import test from 'node:test';
import assert from 'node:assert/strict';
import { effect, reactive, stop as stopEffect } from '@vue/reactivity';
import { createTenantBrandingEditor, readableForeground } from '../../resources/js/tenant-branding.js';

const defaults = {
    primary: '#496C35',
    accent: '#B8885A',
    primaryForeground: '#FFFFFF',
    accentForeground: '#000000',
    description: 'Una barbería cercana',
    bookingHeading: 'Tu próxima cita, a tu manera.',
    shopName: 'Barbería Aurora',
    logoUrl: null,
    coverUrl: null,
};

function createEditor(options = {}) {
    const created = [];
    const revoked = [];
    const editor = createTenantBrandingEditor({
        initial: defaults,
        createObjectURL: (file) => {
            const url = `blob:${file.name}:${created.length}`;
            created.push(url);
            return url;
        },
        revokeObjectURL: (url) => revoked.push(url),
        ...options,
    });

    return { editor, created, revoked };
}

function observeSnapshots(editor, snapshot) {
    const snapshots = [];
    const runner = effect(() => snapshots.push(snapshot(editor)));

    return { snapshots, stop: () => stopEffect(runner) };
}

test('Alpine-reactive color and presentation snapshots update through editor methods', () => {
    const { editor } = createEditor();
    const state = reactive(editor);
    const { snapshots, stop } = observeSnapshots(state, (current) => ({
        primary: current.values.primary,
        draft: current.colorDrafts.primary,
        foreground: current.values.primaryForeground,
        description: current.values.description,
    }));

    state.setColor('primary', '#F5F5F5');
    state.setPresentation('Presentación reactiva');

    assert.ok(snapshots.length >= 3);
    assert.deepEqual(snapshots.at(-1), {
        primary: '#F5F5F5',
        draft: '#F5F5F5',
        foreground: '#000000',
        description: 'Presentación reactiva',
    });
    stop();
});

test('plain-text booking heading drafts are dirty and discard to the saved heading', () => {
    const { editor } = createEditor();
    editor.setBookingHeading('<img src=x onerror=alert(1)> Reserva a tu ritmo');

    assert.equal(editor.dirty, true);
    assert.equal(editor.preview.bookingHeading, '<img src=x onerror=alert(1)> Reserva a tu ritmo');

    editor.discard();

    assert.equal(editor.dirty, false);
    assert.equal(editor.values.bookingHeading, defaults.bookingHeading);
});

test('assignment policy drafts mark the editor dirty and discard to the saved policy', () => {
    const { editor } = createEditor({ initial: { ...defaults, assignmentPolicy: 'lowest_price' } });
    editor.values.assignmentPolicy = 'least_daily_appointments';

    assert.equal(editor.dirty, true);

    editor.discard();

    assert.equal(editor.dirty, false);
    assert.equal(editor.values.assignmentPolicy, 'lowest_price');
});

test('Alpine-reactive viewport snapshots update when preview mode changes', () => {
    const { editor } = createEditor();
    const state = reactive(editor);
    const { snapshots, stop } = observeSnapshots(state, (current) => current.previewWidth);

    state.setPreviewMode('mobile');

    assert.ok(snapshots.length >= 2);
    assert.equal(snapshots.at(-1), '390px');
    state.setPreviewMode('desktop');
    assert.equal(snapshots.at(-1), '1280px');
    stop();
});

test('Alpine-reactive file snapshots update for selection and replacement', () => {
    const { editor } = createEditor();
    const state = reactive(editor);
    const { snapshots, stop } = observeSnapshots(state, (current) => ({
        url: current.preview.logoUrl,
        file: current.selectedFiles.logo?.name ?? null,
    }));

    state.selectFile('logo', { name: 'primero.png' });
    state.selectFile('logo', { name: 'segundo.png' });

    assert.ok(snapshots.some((snapshot) => snapshot.url === 'blob:primero.png:0' && snapshot.file === 'primero.png'));
    assert.deepEqual(snapshots.at(-1), { url: 'blob:segundo.png:1', file: 'segundo.png' });
    stop();
});

test('Alpine-reactive reset and discard snapshots reflect current draft and restored saved values', () => {
    const { editor } = createEditor();
    const state = reactive(editor);
    const { snapshots, stop } = observeSnapshots(state, (current) => ({
        primary: current.values.primary,
        accent: current.values.accent,
        foreground: current.values.accentForeground,
        description: current.values.description,
        logo: current.preview.logoUrl,
        selectedLogo: current.selectedFiles.logo?.name ?? null,
    }));

    state.setColor('primary', '#123456');
    state.setColor('accent', '#FFFFFF');
    state.setPresentation('Texto temporal');
    state.selectFile('logo', { name: 'temporal.png' });
    state.resetColors();

    assert.deepEqual(snapshots.at(-1), {
        primary: defaults.primary,
        accent: defaults.accent,
        foreground: '#000000',
        description: 'Texto temporal',
        logo: 'blob:temporal.png:0',
        selectedLogo: 'temporal.png',
    });

    state.setColor('primary', '#ABCDEF');
    state.setPresentation('Se descarta');
    state.setPreviewMode('mobile');
    state.discard();

    assert.ok(snapshots.some((snapshot) => snapshot.description === 'Texto temporal' && snapshot.selectedLogo === 'temporal.png'));
    assert.deepEqual(snapshots.at(-1), {
        primary: defaults.primary,
        accent: defaults.accent,
        foreground: defaults.accentForeground,
        description: defaults.description,
        logo: null,
        selectedLogo: null,
    });
    stop();
});

test('theme drafts keep accessible profile text and restore when discarded', () => {
    const { editor } = createEditor();
    editor.setColor('primary', '#808080');
    assert.equal(editor.canSave, true);
    assert.equal(editor.values.primaryText, '#191814');

    editor.setTheme('dark');
    assert.equal(editor.values.theme, 'dark');
    assert.equal(editor.dirty, true);
    assert.equal(editor.canSave, true);
    assert.equal(editor.values.primaryText, '#F7F3EB');

    editor.discard();
    assert.equal(editor.values.theme, 'light');
    assert.equal(editor.dirty, false);
});

test('accepts a dark-theme primary when its real ink and profile text pairs meet AA', () => {
    const { editor } = createEditor({ initial: { ...defaults, theme: 'dark' } });

    editor.setColor('primary', '#2E4A36');

    assert.equal(editor.canSave, true);
    assert.equal(editor.values.primary, '#2E4A36');
    assert.equal(editor.values.primaryForeground, '#FFFFFF');
    assert.equal(editor.values.primaryText, '#F7F3EB');
});

test('derives readable contrast for light and dark brand backgrounds', () => {
    assert.equal(readableForeground('#F5F5F5'), '#000000');
    assert.equal(readableForeground('#123456'), '#FFFFFF');
    assert.equal(readableForeground('not-a-color'), '#000000');
});

test('draft edits do not mutate saved values and only canonical colors reach the preview', () => {
    const { editor } = createEditor();
    editor.setColor('primary', '#F5F5F5');
    assert.equal(editor.values.primary, '#F5F5F5');
    assert.equal(editor.values.primaryForeground, '#000000');
    assert.equal(editor.saved.primary, '#496C35');

    editor.setColor('primary', '#12');
    assert.equal(editor.colorDrafts.primary, '#12');
    assert.equal(editor.values.primary, '#F5F5F5');
    assert.equal(editor.preview.primary, '#F5F5F5');
});

test('invalid returned form drafts stay out of CSS and discard restores persisted values', () => {
    const { editor } = createEditor({ drafts: {
        primary: 'red; background:url(javascript:alert(1))',
        accent: '#F5F5F5',
        description: '<script>alert(1)</script>',
    } });
    assert.equal(editor.colorDrafts.primary, 'red; background:url(javascript:alert(1))');
    assert.equal(editor.values.primary, '#496C35');
    assert.equal(editor.values.accent, '#F5F5F5');
    assert.equal(editor.values.accentForeground, '#000000');
    assert.equal(editor.preview.description, '<script>alert(1)</script>');

    editor.discard();
    assert.equal(editor.values.primary, defaults.primary);
    assert.equal(editor.values.accent, defaults.accent);
    assert.equal(editor.values.description, defaults.description);
});

test('preview viewport switches between bounded mobile and desktop widths', () => {
    const { editor } = createEditor();
    editor.setPreviewMode('mobile');
    assert.equal(editor.previewMode, 'mobile');
    assert.equal(editor.previewWidth, '390px');
    editor.setPreviewMode('desktop');
    assert.equal(editor.previewMode, 'desktop');
    assert.equal(editor.previewWidth, '1280px');
});

test('file previews use object URLs and discard revokes URLs and restores saved identity', () => {
    const { editor, created, revoked } = createEditor();
    editor.selectFile('logo', { name: 'nuevo-logo.png' });
    editor.selectFile('cover', { name: 'portada.png' });
    assert.deepEqual(editor.selectedFiles, { logo: { name: 'nuevo-logo.png' }, cover: { name: 'portada.png' } });
    assert.equal(editor.preview.logoUrl, 'blob:nuevo-logo.png:0');
    assert.equal(created.join(','), 'blob:nuevo-logo.png:0,blob:portada.png:1');
    assert.equal(editor.preview.logoUrl, created[0]);
    assert.equal(editor.preview.coverUrl, created[1]);

    editor.setPresentation('Borrador sin guardar');
    editor.discard();
    assert.equal(revoked.join(','), created.join(','));
    assert.equal(editor.values.description, defaults.description);
    assert.equal(editor.preview.logoUrl, null);
    assert.equal(editor.preview.coverUrl, null);
    assert.equal(editor.selectedFiles.logo, null);
    assert.equal(editor.selectedFiles.cover, null);
});

test('replacing and disposing file previews clean up every object URL', () => {
    const { editor, created, revoked } = createEditor();
    editor.selectFile('logo', { name: 'primero.png' });
    editor.selectFile('logo', { name: 'segundo.png' });
    editor.dispose();
    assert.equal(revoked.join(','), created.join(','));
});

test('dirty state includes location and presentation drafts and clears after reverting them', () => {
    const { editor } = createEditor();
    editor.values.city = 'Centro';
    assert.equal(editor.dirty, true);

    editor.values.city = editor.saved.city;
    assert.equal(editor.dirty, false);

    editor.setPresentation('Otra descripción');
    assert.equal(editor.dirty, true);
    editor.setPresentation(editor.saved.description);
    assert.equal(editor.dirty, false);
});

test('validation-returned location and presentation drafts begin dirty and discard to saved values', () => {
    const { editor } = createEditor({
        initial: { ...defaults, city: 'Centro', street_address: 'Calle 1' },
        drafts: { city: 'Norte', street_address: 'Calle 2', description: 'Borrador' },
    });

    assert.equal(editor.dirty, true);
    assert.equal(editor.values.city, 'Norte');
    editor.discard();
    assert.equal(editor.dirty, false);
    assert.equal(editor.values.city, 'Centro');
    assert.equal(editor.values.street_address, 'Calle 1');
    assert.equal(editor.values.description, defaults.description);
});

test('resetting colors changes only the draft and never sends a network request', () => {
    const { editor } = createEditor();
    editor.setColor('primary', '#123456');
    editor.setColor('accent', '#FFFFFF');
    editor.selectFile('logo', { name: 'nuevo-logo.png' });
    editor.resetColors();

    assert.equal(editor.values.primary, '#496C35');
    assert.equal(editor.values.accent, '#B8885A');
    assert.equal(editor.saved.primary, '#496C35');
    assert.equal(editor.selectedFiles.logo.name, 'nuevo-logo.png');
    assert.equal(editor.preview.logoUrl, 'blob:nuevo-logo.png:0');
});

function browserEnvironment() {
    const timers = new Map();
    const images = [];
    const requests = [];
    const document = { addEventListener() {}, removeEventListener() {} };
    const windowObject = {
        addEventListener() {}, removeEventListener() {}, cancelAnimationFrame() {}, requestAnimationFrame() { return 1; },
        setTimeout(callback) { timers.set(callback, callback); return callback; },
        clearTimeout(id) { timers.delete(id); },
        Image: class { constructor() { images.push(this); this.naturalWidth = 80; this.naturalHeight = 60; } },
        fetch(url, options) { return new Promise((resolve) => requests.push({ url, options, resolve })); },
    };
    const root = { ownerDocument: document, dataset: { locationPreviewUrl: '/branding/location-preview' }, querySelectorAll: () => [], querySelector: () => ({ value: 'csrf' }) };
    return { root, windowObject, images, requests, flush() { const callbacks = [...timers.values()]; timers.clear(); callbacks.forEach((callback) => callback()); } };
}

test('decoded image replacements ignore late loads and discard releases the draft', () => {
    const environment = browserEnvironment();
    const { editor, revoked } = createEditor(environment);
    editor.selectFile('logo', { name: 'first.png', type: 'image/png', size: 100 });
    editor.selectFile('logo', { name: 'second.png', type: 'image/png', size: 100 });
    assert.equal(editor.preview.logoUrl, null);
    environment.images[1].onload();
    assert.equal(editor.preview.logoUrl, 'blob:second.png:1');
    environment.images[0].onload();
    assert.equal(editor.preview.logoUrl, 'blob:second.png:1');
    assert.ok(revoked.includes('blob:first.png:0'));
    editor.discard();
    assert.equal(editor.preview.logoUrl, null);
    assert.ok(revoked.includes('blob:second.png:1'));
    editor.dispose();
});

test('invalid image selection preserves the saved asset and reports Spanish feedback', () => {
    const environment = browserEnvironment();
    const { editor } = createEditor({ ...environment, initial: { ...defaults, logoUrl: '/saved-logo' } });
    editor.selectFile('logo', { name: 'unsafe.svg', type: 'image/svg+xml', size: 100 });
    assert.equal(editor.preview.logoUrl, '/saved-logo');
    assert.equal(editor.dirty, false);
    assert.match(editor.fileErrors.logo, /PNG, JPEG o WebP/);
    editor.dispose();
});

test('map draft validation ignores stale responses and never saves editor values', async () => {
    const environment = browserEnvironment();
    const { editor } = createEditor(environment);
    editor.setDraft('google_maps_embed_url', 'first'); environment.flush();
    editor.setDraft('google_maps_embed_url', 'second'); environment.flush();
    environment.requests[1].resolve({ ok: true, json: async () => ({ html: '<section>second</section>' }) });
    await new Promise(setImmediate);
    assert.equal(editor.locationHtml, '<section>second</section>');
    environment.requests[0].resolve({ ok: true, json: async () => ({ html: '<section>first</section>' }) });
    await new Promise(setImmediate);
    assert.equal(editor.locationHtml, '<section>second</section>');
    assert.equal(editor.saved.google_maps_embed_url, undefined);
    assert.equal(environment.requests[0].options.method, 'POST');
    assert.equal(environment.requests[0].options.headers['X-CSRF-TOKEN'], 'csrf');
    editor.dispose();
});
