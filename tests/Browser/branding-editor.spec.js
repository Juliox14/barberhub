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

test('dirty editor protects same-window navigation, preserves modified clicks and saves drafts', async ({ page }) => {
    await openBrandingEditor(page);
    await page.getByText('Cuéntales quién eres', { exact: true }).click();
    await page.getByLabel('Descripción breve').fill('Borrador guardado desde el editor');
    await expect(page.getByText('Cambios sin guardar', { exact: true })).toBeVisible();

    let confirmMessage = '';
    page.on('dialog', async (dialog) => {
        confirmMessage = dialog.message();
        await dialog.dismiss();
    });
    await page.getByRole('link', { name: 'Inicio', exact: true }).evaluate((link) => link.click());
    expect(confirmMessage).toContain('cambios sin guardar');
    await expect(page).toHaveURL(/\/branding$/);

    const modifiedClickPrevented = await page.getByRole('link', { name: 'Inicio', exact: true }).evaluate((link) => {
        const event = new MouseEvent('click', { bubbles: true, cancelable: true, view: window, ctrlKey: true, button: 0 });
        link.dispatchEvent(event);
        return event.defaultPrevented;
    });
    expect(modifiedClickPrevented).toBe(false);

    await page.getByRole('button', { name: 'Guardar cambios', exact: true }).click();
    await expect(page).toHaveURL(/\/branding$/);
    await expect(page.getByRole('main').getByText('La identidad de tu barbería se actualizó correctamente.', { exact: true })).toBeVisible();
    await expect(page.getByLabel('Descripción breve')).toHaveValue('Borrador guardado desde el editor');
    await expect(page.locator('.bh-branding-editor__savebar')).toBeHidden();
});
