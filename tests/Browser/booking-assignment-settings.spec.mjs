import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

test('Cualquiera policy lives in gear-menu barbershop settings and persists all choices', async ({ page }, testInfo) => {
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

    await page.getByLabel('Abrir menú de configuración de cuenta', { exact: true }).click();
    await page.getByRole('link', { name: 'Configuración de la barbería', exact: true }).click();
    await expect(page).toHaveURL(/\/settings$/);
    await expect(page.getByRole('heading', { name: 'Configuración de la barbería', exact: true })).toBeVisible();
    const policy = page.getByLabel('Cómo se asigna «Cualquiera»', { exact: true });
    await expect(policy).toBeVisible();
    await expect(policy.locator('option')).toHaveCount(3);
    const prices = page.locator('[name="barbers_can_edit_service_prices"]');
    const pricesEnabled = await prices.isChecked();

    for (const value of ['lowest_price', 'least_daily_appointments', 'stable_order']) {
        await policy.selectOption(value);
        await page.getByRole('button', { name: 'Guardar configuración', exact: true }).click();
        await expect(page.locator('.bh-notifications').getByRole('status').filter({ hasText: 'La configuración de la barbería se actualizó correctamente.' })).toBeVisible();
        await page.reload();
        await expect(policy).toHaveValue(value);
        expect(await prices.isChecked()).toBe(pricesEnabled);
    }
    await page.screenshot({ path: `/tmp/barvel-assignment-settings-${testInfo.project.name}.png`, fullPage: true });

    await page.goto('/barbershops/weekly-browser-test/branding');
    await expect(page.locator('[name="booking_assignment_policy"]')).toHaveCount(0);
    await page.getByLabel('Abrir menú de configuración de cuenta', { exact: true }).click();
    await page.getByRole('link', { name: 'Configuración de la barbería', exact: true }).click();
    await expect(policy).toHaveValue('stable_order');
});
