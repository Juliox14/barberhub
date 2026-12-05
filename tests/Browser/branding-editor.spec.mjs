import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

async function openBrandingEditor(page) {
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed'], { env: process.env });
    await page.goto('/login');
    await page.getByLabel('Correo electrónico', { exact: true }).fill('weekly@example.test');
    await page.getByLabel('Contraseña', { exact: true }).fill('Browser-test-password!42');
    await page.getByRole('button', { name: 'Entrar', exact: true }).click();
    await page.waitForURL(/dashboard/);
    for (const name of ['Cerrar aviso de instalación', 'Cerrar aviso de notificaciones']) {
        const notice = page.getByRole('button', { name, exact: true });
        if (await notice.isVisible()) {
            await notice.click();
        }
    }
    await page.goto('/barbershops/weekly-browser-test/branding');
    await page.locator('iframe[data-booking-preview]').first().waitFor();
}

async function previewFrame(page) {
    return page.frameLocator('iframe[data-booking-preview]').first();
}

async function frameWidth(page) {
    return page.locator('iframe[data-booking-preview]').first().evaluate((frame) => frame.contentDocument.documentElement.clientWidth);
}

test('mobile editor stays usable and keeps draft actions visible while the desktop preview expands', async ({ page }, testInfo) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await openBrandingEditor(page);

    const documentWidth = await page.evaluate(() => document.documentElement.clientWidth);
    const pageWidth = await page.evaluate(() => document.documentElement.scrollWidth);
    expect(pageWidth).toBeLessThanOrEqual(documentWidth);
    for (const control of await page.locator('input[type="color"], input[name="brand_primary_color"], input[name="brand_accent_color"]').all()) {
        const bounds = await control.boundingBox();
        expect(bounds).not.toBeNull();
        expect(bounds.height).toBeGreaterThanOrEqual(44);
        expect(bounds.x + bounds.width).toBeLessThanOrEqual(documentWidth);
    }

    const imagesSection = page.locator('details').filter({ hasText: 'Logo y portada' });
    await page.getByText('Logo y portada', { exact: true }).click();
    await expect(imagesSection).toHaveAttribute('open', '');
    const uploadIcons = page.locator('.bh-branding-editor__upload-icon img');
    await expect(uploadIcons).toHaveCount(2);
    for (const icon of await uploadIcons.all()) {
        await expect(icon).toHaveAttribute('src', /brand-editor-download\.png/);
    }
    for (const upload of await page.locator('.bh-branding-editor__upload').all()) {
        const bounds = await upload.boundingBox();
        expect(bounds).not.toBeNull();
        expect(bounds.x).toBeGreaterThanOrEqual(0);
        expect(bounds.x + bounds.width).toBeLessThanOrEqual(documentWidth);
        expect(bounds.height).toBeLessThan(280);
        const fileInput = await upload.locator('input[type="file"]').boundingBox();
        expect(fileInput).not.toBeNull();
        expect(fileInput.height).toBeLessThanOrEqual(1);
        await expect(upload.locator('.bh-branding-editor__upload-action')).toHaveText('Seleccionar imagen');
        expect(fileInput.x + fileInput.width).toBeLessThanOrEqual(documentWidth);
    }
    await page.getByText('Logo y portada', { exact: true }).click();
    await expect(imagesSection).not.toHaveAttribute('open', '');

    await page.getByText('Cuéntales quién eres', { exact: true }).click();
    await page.getByLabel('Descripción breve').fill('Borrador móvil fiel');
    const savebar = page.locator('.bh-branding-editor__savebar');
    await expect(savebar).toBeVisible();
    const preview = await previewFrame(page);
    await expect(preview.locator('[data-branding-preview-description]')).toHaveText('Borrador móvil fiel');
    await page.evaluate(() => window.scrollTo(0, 0));
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
    await expect(savebar).toBeInViewport();
    const overlaps = async (selector) => page.evaluate((controlSelector) => {
        const bar = document.querySelector('.bh-branding-editor__savebar').getBoundingClientRect();
        const control = controlSelector === 'reset-colors'
            ? Array.from(document.querySelectorAll('button')).find((button) => button.textContent.includes('Restablecer colores predeterminados')).getBoundingClientRect()
            : document.querySelector(controlSelector).getBoundingClientRect();

        return bar.left < control.right && bar.right > control.left && bar.top < control.bottom && bar.bottom > control.top;
    }, selector);
    await expect.poll(() => overlaps('reset-colors')).toBe(false);
    await page.screenshot({ path: `/tmp/barvel-branding-editor-mobile-390x844-${testInfo.project.name}.png`, fullPage: false });

    await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBeGreaterThan(0);
    await expect(savebar).toBeInViewport();
    await expect.poll(() => overlaps('.bh-branding-preview__controls')).toBe(false);

    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.getByRole('button', { name: 'Ampliar vista previa' }).click();
    const dialog = page.getByRole('dialog', { name: 'Vista previa ampliada', exact: true });
    await expect(dialog).toBeVisible();
    await expect(dialog.locator('iframe[data-booking-preview]')).toBeVisible();
    await page.screenshot({ path: `/tmp/barvel-branding-editor-expanded-desktop-${testInfo.project.name}.png`, fullPage: false });
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
});

test('real preview follows unsaved branding, assets and location in desktop and mobile layouts without booking requests', async ({ page }, testInfo) => {
    const requests = [];
    page.on('request', (request) => requests.push({ url: request.url(), method: request.method() }));
    await openBrandingEditor(page);
    requests.length = 0;

    const preview = await previewFrame(page);
    await expect(preview.locator('body.bh-public')).toBeVisible();
    await expect(preview.getByRole('heading', { name: /Tu próxima cita/ })).toBeVisible();
    await expect.poll(() => frameWidth(page)).toBe(1280);
    expect(await preview.locator('.bh-public-columns').evaluate((element) => getComputedStyle(element).gridTemplateColumns.split(' ').length)).toBe(2);
    expect(await page.locator('iframe[data-booking-preview]').first().evaluate((frame) => frame.contentDocument.scripts.length)).toBe(0);
    await page.screenshot({ path: `/tmp/barvel-branding-editor-desktop-${testInfo.project.name}.png`, fullPage: true });

    await page.getByText('Cuéntales quién eres', { exact: true }).click();
    await page.getByLabel('Descripción breve').fill('Cortes con atención personal');
    await page.locator('[name="brand_primary_color"]').fill('#123456');
    await expect(preview.locator('[data-branding-preview-description]')).toHaveText('Cortes con atención personal');
    await page.getByLabel('Título principal del banner').fill('<img src=x> Reserva aquí');
    await expect(preview.locator('[data-branding-preview-heading]')).toHaveText('<img src=x> Reserva aquí');
    await expect(preview.locator('[data-branding-preview-heading] img')).toHaveCount(0);
    await expect.poll(() => page.locator('iframe[data-booking-preview]').first().evaluate((frame) => frame.contentDocument.body.style.getPropertyValue('--bh-brand-primary'))).toBe('#123456');

    await page.getByText('Logo y portada', { exact: true }).click();
    const png = (await imageFile(page, '#336699', 'image.png')).buffer;
    await page.locator('[name="logo"]').setInputFiles({ name: 'brand-logo.png', mimeType: 'image/png', buffer: png });
    await expect(preview.locator('[data-branding-preview-logo]').first()).toBeVisible();
    await expect(preview.locator('[data-branding-preview-logo-fallback]')).toBeHidden();
    await expect(preview.locator('[data-branding-preview-logo]').first()).toHaveAttribute('src', /^blob:/);
    await page.locator('[name="cover"]').setInputFiles({ name: 'brand-cover.png', mimeType: 'image/png', buffer: png });
    await expect(preview.locator('[data-branding-preview-cover]')).toBeVisible();
    await expect(preview.locator('[data-branding-preview-cover]')).toHaveAttribute('src', /^blob:/);

    await page.getByText('Cómo encontrarte', { exact: true }).click();
    await page.locator('[name="city"]').fill('Centro');
    await page.locator('[name="street_address"]').fill('Avenida del Norte 12');
    await expect(preview.locator('[data-branding-preview-address]')).toHaveText('Avenida del Norte 12, Centro');
    await page.getByRole('button', { name: 'Móvil', exact: true }).click();
    await expect.poll(() => frameWidth(page)).toBe(390);
    expect(await preview.locator('.bh-public-columns').evaluate((element) => getComputedStyle(element).gridTemplateColumns.split(' ').length)).toBe(1);

    await page.getByRole('button', { name: 'Descartar', exact: true }).click();
    await expect(page.locator('.bh-branding-editor__savebar')).toBeHidden();
    await expect(page.locator('[name="city"]')).toHaveValue('');
    await expect(preview.locator('[data-branding-preview-description]')).not.toHaveText('Cortes con atención personal');
    await expect(preview.locator('[data-branding-preview-logo]').first()).toBeHidden();
    await expect(preview.locator('[data-branding-preview-logo-fallback]')).toBeVisible();
    await expect(preview.locator('[data-branding-preview-cover]')).toBeHidden();
    await expect.poll(() => page.locator('iframe[data-booking-preview]').first().evaluate((frame) => frame.contentDocument.body.style.getPropertyValue('--bh-brand-primary'))).toBe('#496C35');

    await page.screenshot({ path: `/tmp/barvel-branding-editor-mobile-${testInfo.project.name}.png`, fullPage: true });
    await page.getByRole('button', { name: 'Ampliar vista previa' }).click();
    const dialog = page.getByRole('dialog', { name: 'Vista previa ampliada', exact: true });
    await expect(dialog).toBeVisible();
    await expect(dialog.locator('iframe[data-booking-preview]')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(page.getByRole('button', { name: 'Ampliar vista previa' })).toBeFocused();

    const blockedOperations = requests.filter(({ url, method }) => /availability|summary|email-code/.test(url) || (['POST', 'PUT', 'PATCH', 'DELETE'].includes(method) && !url.endsWith('/branding/location-preview')));
    expect(blockedOperations).toEqual([]);
});

test('theme saves and discards as owner branding settings', async ({ page }) => {
    await openBrandingEditor(page);
    await expect(page.locator('[name="brand_accent_color"]')).toHaveCount(0);
    await expect(page.getByLabel('Color de acento', { exact: true })).toHaveCount(0);
    await expect(page.getByRole('radio', { name: 'Claro', exact: true })).toBeChecked();

    await page.getByRole('radio', { name: 'Oscuro', exact: true }).check();
    await page.locator('[name="brand_primary_color"]').fill('#D6A84F');
    await expect.poll(() => page.locator('iframe[data-booking-preview]').first().evaluate((frame) => frame.contentDocument.body.dataset.theme)).toBe('dark');
    await expect(page.locator('.bh-branding-editor__save')).toBeEnabled();
    await page.getByRole('button', { name: 'Guardar cambios', exact: true }).click();
    await expect(page.locator('.bh-notifications').getByRole('status').filter({ hasText: 'La identidad de tu barbería se actualizó correctamente.' })).toBeVisible();
    await expect(page.getByRole('main').getByText('La identidad de tu barbería se actualizó correctamente.', { exact: true })).toHaveCount(0);
    await expect(page.getByRole('radio', { name: 'Oscuro', exact: true })).toBeChecked();
    await expect(page.locator('[name="booking_assignment_policy"]')).toHaveCount(0);

    await page.getByRole('radio', { name: 'Claro', exact: true }).check();
    await page.getByRole('button', { name: 'Descartar', exact: true }).click();
    await expect(page.getByRole('radio', { name: 'Oscuro', exact: true })).toBeChecked();
    await expect(page.locator('[name="booking_assignment_policy"]')).toHaveCount(0);
    await expect.poll(() => page.locator('iframe[data-booking-preview]').first().evaluate((frame) => frame.contentDocument.body.dataset.theme)).toBe('dark');
});

async function imageFile(page, color, name) {
    const data = await page.evaluate((fill) => {
        const canvas = document.createElement('canvas');
        canvas.width = 80; canvas.height = 60;
        const context = canvas.getContext('2d');
        context.fillStyle = fill; context.fillRect(0, 0, 80, 60);
        return canvas.toDataURL('image/png').split(',')[1];
    }, color);
    return { name, mimeType: 'image/png', buffer: Buffer.from(data, 'base64') };
}

test('correction: custom uploads decode replacements in thumbnails and both booking previews', async ({ page }) => {
    await openBrandingEditor(page);
    await page.getByText('Logo y portada', { exact: true }).click();
    for (const field of ['logo', 'cover']) {
        for (const [index, color] of ['#ff0000', '#0000ff'].entries()) {
            await page.locator(`[name="${field}"]`).setInputFiles(await imageFile(page, color, `${field}-${index}.png`));
            const thumbnail = page.locator(`[data-upload-preview="${field}"]`);
            await expect(thumbnail).toBeVisible();
            await expect.poll(() => thumbnail.evaluate((img) => img.complete && img.naturalWidth)).toBe(80);
            const expectedPixel = index === 0 ? [255, 0, 0] : [0, 0, 255];
            await expect.poll(() => thumbnail.evaluate((img) => {
                const canvas = document.createElement('canvas'); canvas.width = 1; canvas.height = 1;
                const drawing = canvas.getContext('2d'); drawing.drawImage(img, 0, 0);
                return Array.from(drawing.getImageData(0, 0, 1, 1).data).slice(0, 3);
            })).toEqual(expectedPixel);
            await expect.poll(() => page.locator('iframe[data-booking-preview]').first().evaluate((frame, key) => {
                const img = frame.contentDocument.querySelector(`[data-branding-preview-${key}]`);
                return img.complete && img.naturalWidth;
            }, field)).toBe(80);
            await expect.poll(() => page.locator('iframe[data-booking-preview]').first().evaluate((frame, key) => {
                const img = frame.contentDocument.querySelector(`[data-branding-preview-${key}]`);
                const canvas = frame.contentDocument.createElement('canvas'); canvas.width = 1; canvas.height = 1;
                const drawing = canvas.getContext('2d'); drawing.drawImage(img, 0, 0);
                return Array.from(drawing.getImageData(0, 0, 1, 1).data).slice(0, 3);
            }, field)).toEqual(expectedPixel);
        }
    }
    await page.getByRole('button', { name: 'Ampliar vista previa' }).click();
    for (const field of ['logo', 'cover']) {
        const image = page.getByRole('dialog').frameLocator('iframe[data-booking-preview]').locator(`[data-branding-preview-${field}]`).first();
        await expect.poll(() => image.evaluate((img) => img.complete && img.naturalWidth)).toBe(80);
    }
    await page.keyboard.press('Escape');
    await page.getByRole('button', { name: 'Descartar', exact: true }).click();
    await expect(page.locator('[data-upload-preview="logo"]')).toBeHidden();
    await expect(page.locator('[data-upload-preview="cover"]')).toBeHidden();
});

test('correction: validated unsaved map renders in its actual booking slot and discard removes it', async ({ page }) => {
    await page.route('https://www.google.com/maps/embed?**', (route) => route.fulfill({ contentType: 'text/html', body: '<html><body style="margin:0;background:#d5e5d5">Mapa de prueba</body></html>' }));
    await openBrandingEditor(page);
    await page.getByText('Cómo encontrarte', { exact: true }).click();
    await page.getByText('Opciones avanzadas del mapa y coordenadas', { exact: true }).click();
    const map = page.locator('[data-branding-preview-map]').first();
    await page.locator('[name="google_maps_embed_url"]').fill('<iframe src="https://www.google.com/maps/embed?pb=draft-map"></iframe>');
    await expect(map).toBeVisible();
    await expect(map).toHaveAttribute('src', 'https://www.google.com/maps/embed?pb=draft-map');
    await page.locator('[name="google_maps_embed_url"]').fill('https://evil.test/maps');
    await expect(map).toBeHidden();
    await expect(page.locator('[data-map-preview-error]')).toContainText('Google Maps');
    await page.getByRole('button', { name: 'Descartar', exact: true }).click();
    await expect(map).toBeHidden();
});

test('correction: mobile viewport is centered inline and expanded without desktop whitespace', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 1000 });
    await openBrandingEditor(page);
    await page.getByRole('button', { name: 'Móvil', exact: true }).click();
    const centered = async (frame) => frame.evaluate((el) => {
        const box = el.getBoundingClientRect();
        const stage = el.parentElement.getBoundingClientRect();
        return Math.abs((box.left + box.width / 2) - (stage.left + stage.width / 2));
    });
    const frame = page.locator('iframe[data-booking-preview]').first();
    await expect.poll(() => centered(frame)).toBeLessThan(2);
    await expect.poll(() => frameWidth(page)).toBe(390);
    await page.getByRole('button', { name: 'Ampliar vista previa' }).click();
    await expect.poll(() => centered(page.getByRole('dialog').locator('iframe[data-booking-preview]'))).toBeLessThan(2);
});

test('correction: saved preview matches the actual public booking at desktop and mobile widths', async ({ page, context, browser }, testInfo) => {
    const scriptErrors = [];
    page.on('pageerror', (error) => scriptErrors.push(error.message));
    await context.route('https://maps.google.com/**', (route) => route.fulfill({ contentType: 'text/html', body: '<html><body style="margin:0;background:#d5e5d5">Mapa de prueba · Madrid</body></html>' }));
    await openBrandingEditor(page);
    await page.getByText('Logo y portada', { exact: true }).click();
    await page.locator('[name="logo"]').setInputFiles(await imageFile(page, '#a0522d', 'logo-real.png'));
    await page.locator('[name="cover"]').setInputFiles(await imageFile(page, '#4682b4', 'portada-real.png'));
    await expect.poll(() => page.locator('[data-upload-preview="cover"]').evaluate((image) => image.naturalWidth)).toBe(80);
    await page.getByText('Cómo encontrarte', { exact: true }).click();
    await page.locator('[name="city"]').fill('Madrid');
    await page.getByText('Opciones avanzadas del mapa y coordenadas', { exact: true }).click();
    await page.locator('[name="latitude"]').fill('40.4168');
    await page.locator('[name="longitude"]').fill('-3.7038');
    await expect(page.locator('[data-branding-preview-map]').first()).toBeVisible();
    await page.getByRole('button', { name: 'Guardar cambios', exact: true }).click();
    await expect(page.locator('.bh-notifications').getByRole('status').filter({ hasText: 'La identidad de tu barbería se actualizó correctamente.' })).toBeVisible();
    await expect(page.getByRole('main').getByText('La identidad de tu barbería se actualizó correctamente.', { exact: true })).toHaveCount(0);
    const publicContext = await browser.newContext();
    await publicContext.route('https://maps.google.com/**', (route) => route.fulfill({ contentType: 'text/html', body: '<html><body style="margin:0;background:#d5e5d5">Mapa de prueba · Madrid</body></html>' }));
    const publicPage = await publicContext.newPage();
    const measure = (document) => {
        const selectors = ['.bh-public-intro', '.bh-public-intro__copy', '.bh-public-intro__media', '.bh-public-intro__brand', '.bh-public-location', '.bh-public-location__map', '.bh-public-mobile-bar'];
        return selectors.map((selector) => {
            const element = document.querySelector(selector);
            const box = element.getBoundingClientRect();
            const style = document.defaultView.getComputedStyle(element);
            return { selector, x: box.x, y: box.y, width: box.width, height: box.height, font: style.fontFamily, size: style.fontSize, background: style.backgroundColor };
        });
    };
    for (const width of [1280, 390]) {
        await page.getByRole('button', { name: width === 390 ? 'Móvil' : 'Escritorio', exact: true }).click();
        await publicPage.setViewportSize({ width, height: 844 });
        const response = await publicPage.goto('http://127.0.0.1:8876/barbershops/weekly-browser-test/book');
        expect(response.status()).toBe(200);
        await publicPage.evaluate(() => document.fonts.ready);
        await expect(publicPage.locator('.bh-public-intro__brand img')).toBeVisible();
        const real = await publicPage.evaluate((source) => new Function('document', `return (${source})(document);`)(document), measure.toString());
        const frame = page.locator('iframe[data-booking-preview]').first();
        await frame.evaluate((iframe) => iframe.contentWindow.scrollTo(0, 0));
        const preview = await frame.evaluate((iframe, source) => new Function('document', `return (${source})(document);`)(iframe.contentDocument), measure.toString());
        for (let index = 0; index < real.length; index++) {
            expect(preview[index].font).toBe(real[index].font);
            expect(preview[index].size).toBe(real[index].size);
            expect(preview[index].background).toBe(real[index].background);
            for (const dimension of ['x', 'y', 'width', 'height']) {
                expect(Math.abs(preview[index][dimension] - real[index][dimension]), `${width}px ${real[index].selector} ${dimension}`).toBeLessThan(2);
            }
        }
        await page.frameLocator('iframe[data-booking-preview]').first().locator('[data-branding-preview-map-slot]').scrollIntoViewIfNeeded();
        const readMapAlignment = (expanded = false) => page.evaluate((useDialog) => {
            const scope = useDialog ? document.querySelector('dialog[open]') : document;
            const frame = scope.querySelector('iframe[data-booking-preview]');
            const slot = frame.contentDocument.querySelector('[data-branding-preview-map-slot]').getBoundingClientRect();
            const frameBounds = frame.getBoundingClientRect();
            const mapElement = scope.querySelector('[data-branding-preview-map]');
            const mapBounds = mapElement.getBoundingClientRect();
            const stage = frame.closest('.bh-branding-preview__stage');
            const scale = frameBounds.width / frame.contentDocument.documentElement.clientWidth;
            const expected = {
                x: frameBounds.x + slot.x * scale,
                y: frameBounds.y + slot.y * scale,
                width: slot.width * scale,
                height: slot.height * scale,
            };
            const center = { x: mapBounds.x + mapBounds.width / 2, y: mapBounds.y + mapBounds.height / 2 };
            const hitTarget = document.elementFromPoint(center.x, center.y);
            const paint = {
                centerInViewport: center.x >= 0 && center.x < window.innerWidth && center.y >= 0 && center.y < window.innerHeight,
                centerHit: hitTarget === mapElement,
                hitTarget: hitTarget?.tagName ?? null,
            };
            const scroll = { childScrollY: frame.contentWindow.scrollY, stageScrollTop: stage.scrollTop, pageScrollY: window.scrollY };
            return { map: { x: mapBounds.x, y: mapBounds.y, width: mapBounds.width, height: mapBounds.height }, expected, differences: Object.fromEntries(['x', 'y', 'width', 'height'].map((dimension) => [dimension, mapBounds[dimension] - expected[dimension]])), scroll, paint };
        }, expanded);
        const expectMapAligned = async (expanded = false, requirePaint = false) => {
            let alignment;
            await expect.poll(async () => {
                alignment = await readMapAlignment(expanded);
                return {
                    aligned: Object.values(alignment.differences).every((difference) => Math.abs(difference) < 2),
                    ...alignment,
                };
            }).toMatchObject({ aligned: true, ...(requirePaint ? { paint: { centerInViewport: true, centerHit: true } } : {}) });
            for (const dimension of ['x', 'y', 'width', 'height']) {
                expect(Math.abs(alignment.differences[dimension]), `${width}px ${expanded ? 'expanded' : 'inline'} map ${dimension}: ${JSON.stringify(alignment)}`).toBeLessThan(2);
            }
            return alignment;
        };
        await expectMapAligned();
        const previewFrame = page.locator('iframe[data-booking-preview]').first();
        const previewMapSlot = page.frameLocator('iframe[data-booking-preview]').first().locator('[data-branding-preview-map-slot]');
        await previewFrame.evaluate((frame) => frame.contentWindow.scrollTo(0, 0));
        await expect.poll(() => previewFrame.evaluate((frame) => frame.contentWindow.scrollY)).toBe(0);
        await expectMapAligned();
        await previewMapSlot.scrollIntoViewIfNeeded();
        await expectMapAligned();
        await publicPage.locator('.bh-public-location__map').scrollIntoViewIfNeeded();
        await expect(publicPage.frameLocator('.bh-public-location__map').locator('body')).toContainText('Mapa de prueba');
        await expect(page.frameLocator('[data-branding-preview-map]').first().locator('body')).toContainText('Mapa de prueba');
        await publicPage.screenshot({ path: `/tmp/barvel-corrected-public-${width}-${testInfo.project.name}.png`, fullPage: true });
        await page.locator('.bh-branding-editor__preview').screenshot({ path: `/tmp/barvel-corrected-preview-${width}-${testInfo.project.name}.png` });
        await page.getByRole('button', { name: 'Ampliar vista previa' }).click();
        const expandedMapSlot = page.getByRole('dialog').frameLocator('[data-booking-preview]').locator('[data-branding-preview-map-slot]');
        const expandedFrame = page.getByRole('dialog').locator('iframe[data-booking-preview]');
        await expandedMapSlot.scrollIntoViewIfNeeded();
        await expect(page.getByRole('dialog').frameLocator('[data-branding-preview-map]').locator('body')).toContainText('Mapa de prueba');
        await expectMapAligned(true, true);
        await page.getByRole('dialog').screenshot({ path: `/tmp/barvel-corrected-expanded-${width}-${testInfo.project.name}.png` });
        await expandedFrame.evaluate((frame) => frame.contentWindow.scrollTo(0, 0));
        await expect.poll(() => expandedFrame.evaluate((frame) => frame.contentWindow.scrollY)).toBe(0);
        await expectMapAligned(true);
        await expandedMapSlot.scrollIntoViewIfNeeded();
        await expectMapAligned(true, true);
        await page.getByRole('dialog').screenshot({ path: `/tmp/barvel-corrected-expanded-${width}-${testInfo.project.name}.png` });
        await page.keyboard.press('Escape');
    }
    const savedCover = await page.locator('[data-upload-preview="cover"]').getAttribute('src');
    const savedLogo = await page.locator('[data-upload-preview="logo"]').getAttribute('src');
    await page.getByText('Logo y portada', { exact: true }).click();
    await page.locator('[name="cover"]').setInputFiles(await imageFile(page, '#008000', 'unsaved-cover.png'));
    await expect(page.locator('[data-upload-preview="cover"]')).toHaveAttribute('src', /^blob:/);
    await publicPage.reload();
    await expect(publicPage.locator('.bh-public-cover')).toHaveAttribute('src', savedCover);
    await page.getByRole('button', { name: 'Descartar', exact: true }).click();
    await expect(page.locator('[data-upload-preview="cover"]')).toHaveAttribute('src', savedCover);
    await expect(page.locator('[data-upload-preview="logo"]')).toHaveAttribute('src', savedLogo);
    await publicContext.close();
    expect(scriptErrors).toEqual([]);
});
