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
        expect(fileInput.height).toBeGreaterThanOrEqual(44);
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
    await expect.poll(() => page.locator('iframe[data-booking-preview]').first().evaluate((frame) => frame.contentDocument.body.style.getPropertyValue('--bh-brand-primary'))).toBe('#123456');

    await page.getByText('Logo y portada', { exact: true }).click();
    const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=', 'base64');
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

    const blockedOperations = requests.filter(({ url, method }) => /availability|summary|email-code/.test(url) || ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method));
    expect(blockedOperations).toEqual([]);
});
