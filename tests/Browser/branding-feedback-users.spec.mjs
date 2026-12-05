import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

test('branding save uses one transient toast and booking Cualquiera uses the two-user icon', async ({ page }) => {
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
    await page.getByText('Cuéntales quién eres', { exact: true }).click();
    await expect(page.locator('[name="booking_heading"]')).toBeVisible();
    await page.locator('[name="booking_heading"]').fill('Reserva personalizada');
    await page.clock.install();
    await page.getByRole('button', { name: 'Guardar cambios', exact: true }).click();

    const success = 'La identidad de tu barbería se actualizó correctamente.';
    const toast = page.locator('.bh-notifications').getByRole('status').filter({ hasText: success });
    await expect(toast).toBeVisible();
    await expect(toast).toHaveCount(1);
    await expect(page.getByRole('main').getByText(success, { exact: true })).toHaveCount(0);
    await page.clock.fastForward(5000);
    await expect(toast).toBeHidden();

    for (const viewport of [{ width: 1280, height: 900 }, { width: 390, height: 844 }]) {
        await page.setViewportSize(viewport);
        await page.goto('/barbershops/weekly-browser-test/book');
        const anyBarber = page.getByRole('radio', { name: 'Cualquiera', exact: true });
        const icon = page.locator('[data-icon="booking-users"]');
        await expect(anyBarber).toBeVisible();
        await expect(icon).toBeVisible();
        await expect(icon).toHaveAttribute('aria-hidden', 'true');
        await expect(icon).toHaveAttribute('style', /booking-users\.png/);
        await expect(page.getByText('✳', { exact: true })).toHaveCount(0);

        for (let tab = 0; tab < 8; tab++) {
            await page.keyboard.press('Tab');
            if (await anyBarber.evaluate((input) => input === document.activeElement)) {
                break;
            }
        }
        await expect(anyBarber).toBeFocused();
        const avatar = page.locator('.bh-public-barber-choice--any .bh-public-barber-choice__avatar');
        await expect(avatar).toHaveCSS('outline-width', '3px');
        await expect(avatar).toHaveCSS('outline-color', 'rgb(22, 131, 74)');
        await page.keyboard.press('Space');
        await expect(page.locator('input[type="radio"][name="barber_id"][value="any"]')).toBeChecked();
        await expect(page.locator('[data-public-booking] input[type="hidden"][name="barber_id"]')).toHaveValue('any');
        if (viewport.width < 768) {
            await expect(page.locator('[data-booking-wizard]')).toHaveAttribute('data-wizard-step', '2');
        }
        await expect(avatar).toHaveCSS('border-top-color', 'rgb(22, 131, 74)');
    }

    await page.goto('/barbershops/weekly-browser-test/branding');
    const preview = page.frameLocator('iframe[data-booking-preview]').first();
    await expect(preview.locator('[data-icon="booking-users"]')).toBeVisible();
    await expect(preview.locator('[data-icon="booking-users"]')).toHaveAttribute('aria-hidden', 'true');
});
