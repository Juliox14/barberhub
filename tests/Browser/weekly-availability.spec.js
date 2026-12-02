import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

const path = '/barbershops/weekly-browser-test/barber-availability';

test('weekly editor supports responsive complete saves and appointment confirmation', async ({ page }, testInfo) => {
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed'], { env: process.env });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/login');
    await page.getByLabel('Correo electrónico', { exact: true }).fill('weekly@example.test');
    await page.getByLabel('Contraseña', { exact: true }).fill('Browser-test-password!42');
    await page.getByRole('button', { name: 'Entrar', exact: true }).click();
    await page.waitForURL(/dashboard/);
    await page.goto(path);
    await expect(page.getByRole('heading', { name: 'Horarios del equipo' })).toBeVisible();
    if (testInfo.project.name === 'mobile') {
        await page.getByRole('button', { name: 'Cerrar aviso de instalación', exact: true }).click();
        await page.getByRole('button', { name: 'Cerrar aviso de notificaciones', exact: true }).click();
        await expect(page.getByRole('alert', { name: 'Instalación de Barvel', exact: true })).toBeHidden();
        await expect(page.getByRole('alert', { name: 'Notificaciones de Barvel', exact: true })).toBeHidden();
    }
    const save = page.getByRole('button', { name: 'Guardar cambios', exact: true });
    await expect(save).toBeDisabled();
    const region = testInfo.project.name === 'mobile'
        ? page.getByLabel('Horarios por barbero')
        : page.getByRole('region', { name: /Matriz semanal/ });
    await expect(region).toBeVisible();
    await expect(region.getByRole('button', { name: /Sin configurar/ }).first()).toBeVisible();
    await expect(region.getByRole('button', { name: /Día libre/ }).first()).toBeVisible();
    await expect(region.getByText('Inactive test barber')).toHaveCount(0);
    await expect(region.getByRole('button', { name: /Domingo/ })).toHaveCount(0);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await page.screenshot({ path: testInfo.outputPath('weekly-initial.png'), fullPage: true });

    if (testInfo.project.name === 'desktop') {
        await expect(region.locator('thead th').first()).toHaveCSS('position', 'sticky');
        await expect(region.locator('tbody th').first()).toHaveCSS('position', 'sticky');
    }
    await region.getByRole('button', { name: /First test barber · Lunes:/ }).click();
    const editor = page.getByRole('dialog', { name: 'Editar horario', exact: true });
    await expect(editor).toBeVisible();
    await editor.getByLabel('Día libre', { exact: true }).check();
    await editor.getByRole('button', { name: 'Aplicar a los días seleccionados' }).click();
    await expect(editor).toBeHidden();
    await expect(region.getByRole('button', { name: /First test barber · Lunes: Día libre, sin guardar/ })).toBeVisible();
    await expect(save).toBeDisabled();

    await page.getByRole('button', { name: 'Usar horario de apertura', exact: true }).click();
    await page.getByRole('dialog', { name: 'Usar horario de apertura', exact: true }).getByRole('button', { name: 'Aplicar a todo el equipo' }).click();
    await expect(save).toBeEnabled();
    await region.getByRole('button', { name: /First test barber · Lunes:/ }).click();
    await editor.getByLabel('Entrada', { exact: true }).fill('10:00');
    await editor.getByLabel('Martes', { exact: false }).check();
    await editor.getByRole('button', { name: 'Aplicar a los días seleccionados' }).click();
    await expect(region.getByRole('button', { name: /First test barber · Martes: 10:00/ })).toBeVisible();
    await save.click();
    const conflicts = page.getByRole('dialog', { name: 'Hay citas fuera del nuevo horario', exact: true });
    await expect(conflicts).toBeVisible();
    await expect(conflicts.getByText('09:00 – 09:30', { exact: true })).toBeVisible();
    await conflicts.getByRole('button', { name: 'Volver a revisar' }).click();
    await expect(save).toBeEnabled();
    await save.click();
    await expect(conflicts).toBeVisible();
    await conflicts.getByRole('button', { name: 'Guardar y conservar las citas', exact: true }).click();
    await expect(page.getByText('Horarios semanales guardados.', { exact: true })).toBeVisible();
    await expect(save).toBeDisabled();
    await page.reload();
    await expect(region.getByRole('button', { name: /First test barber · Lunes: 10:00 – 18:00$/ })).toBeVisible();

    await page.getByRole('button', { name: 'Copiar semana', exact: true }).click();
    const copy = page.getByRole('dialog', { name: 'Copiar semana', exact: true });
    await copy.getByLabel('Copiar de').selectOption({ label: 'First test barber' });
    await copy.getByLabel('Second test barber', { exact: true }).check();
    await copy.getByRole('button', { name: 'Copiar horarios', exact: true }).click();
    await expect(region.getByRole('button', { name: /Second test barber · Lunes: 10:00 – 18:00, sin guardar/ })).toBeVisible();
    await save.click();
    await expect(page.getByText('Horarios semanales guardados.', { exact: true })).toBeVisible();
    await page.screenshot({ path: testInfo.outputPath('weekly-saved.png'), fullPage: true });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    expect(errors).toEqual([]);
});
