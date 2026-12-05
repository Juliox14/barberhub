import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

test('dark brand contrast saves the raw color and keeps shared profile text roles readable', async ({ page }, testInfo) => {
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed'], { env: process.env });
    await page.goto('/login');
    await page.getByLabel('Correo electrónico', { exact: true }).fill('weekly@example.test');
    await page.getByLabel('Contraseña', { exact: true }).fill('Browser-test-password!42');
    await page.getByRole('button', { name: 'Entrar', exact: true }).click();
    await page.waitForURL(/dashboard/);
    await page.goto('/barbershops/weekly-browser-test/branding');

    const frame = page.locator('iframe[data-booking-preview]').first();
    const preview = page.frameLocator('iframe[data-booking-preview]').first();
    await page.getByRole('radio', { name: 'Oscuro', exact: true }).check();
    await page.locator('[name="brand_primary_color"]').fill('#2E4A36');
    await expect(page.locator('.bh-branding-editor__save')).toBeEnabled();
    await expect.poll(() => frame.evaluate((element) => element.contentDocument.body.style.getPropertyValue('--bh-brand-primary'))).toBe('#2E4A36');
    await expect.poll(() => frame.evaluate((element) => element.contentDocument.body.style.getPropertyValue('--bh-brand-primary-text'))).toBe('#F7F3EB');

    const contrastRoles = await preview.locator('body').evaluate((body) => {
        const surface = body.style.getPropertyValue('--bh-brand-surface');
        const ink = body.style.getPropertyValue('--bh-brand-primary-ink');
        const text = body.style.getPropertyValue('--bh-brand-primary-text');
        const primary = body.style.getPropertyValue('--bh-brand-primary');
        const sample = document.createElement('canvas');
        sample.width = sample.height = 1;
        const context = sample.getContext('2d');
        const ratio = (foreground, background) => {
            const luminance = (color) => {
                context.clearRect(0, 0, 1, 1);
                context.fillStyle = surface;
                context.fillRect(0, 0, 1, 1);
                context.fillStyle = color;
                context.fillRect(0, 0, 1, 1);
                const [red, green, blue] = Array.from(context.getImageData(0, 0, 1, 1).data).slice(0, 3).map((channel) => {
                    const normalized = channel / 255;
                    return normalized <= 0.04045 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4;
                });
                return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
            };
            const foregroundLuminance = luminance(foreground);
            const backgroundLuminance = luminance(background);
            return (Math.max(foregroundLuminance, backgroundLuminance) + 0.05) / (Math.min(foregroundLuminance, backgroundLuminance) + 0.05);
        };
        const avatar = document.createElement('span');
        avatar.className = 'bh-profile-avatar';
        avatar.textContent = 'B';
        const badge = document.createElement('span');
        badge.className = 'bh-profile-completed';
        badge.textContent = 'Prueba';
        const identity = document.createElement('div');
        identity.className = 'bh-profile-identity';
        const identityText = document.createElement('strong');
        identityText.textContent = 'Prueba';
        identity.append(identityText);
        document.body.append(avatar, badge, identity);
        const result = {
            ink,
            text,
            badgeText: getComputedStyle(badge).color,
            badgeBackground: getComputedStyle(badge).backgroundColor,
            identityColor: getComputedStyle(identityText).color,
            avatarRatio: ratio(getComputedStyle(avatar).color, getComputedStyle(avatar).backgroundColor),
            badgeRatio: ratio(getComputedStyle(badge).color, getComputedStyle(badge).backgroundColor),
            identityRatio: ratio(getComputedStyle(identityText).color, surface),
            primary,
            surface,
        };
        avatar.remove();
        badge.remove();
        identity.remove();
        return result;
    });
    expect(contrastRoles).toMatchObject({ ink: '#FFFFFF', text: '#F7F3EB' });
    expect(contrastRoles.badgeText).toBe('rgb(247, 243, 235)');
    expect(contrastRoles.identityColor).toBe('rgb(247, 243, 235)');
    expect(contrastRoles.avatarRatio).toBeGreaterThanOrEqual(4.5);
    expect(contrastRoles.badgeRatio).toBeGreaterThanOrEqual(4.5);
    expect(contrastRoles.identityRatio).toBeGreaterThanOrEqual(4.5);

    await page.getByRole('button', { name: 'Guardar cambios', exact: true }).click();
    await expect(page.locator('.bh-notifications').getByRole('status').filter({ hasText: 'La identidad de tu barbería se actualizó correctamente.' })).toBeVisible();
    await expect(page.locator('.bh-branding-editor__save')).toBeHidden();
    await expect(page.locator('[name="brand_primary_color"]')).toHaveValue('#2E4A36');
    await expect(preview.locator('body')).toHaveAttribute('data-theme', 'dark');
    await frame.screenshot({ path: `/tmp/barvel-contrast-preview-${testInfo.project.name}.png` });
});
