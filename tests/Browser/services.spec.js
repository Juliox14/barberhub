import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

const path = '/barbershops/weekly-browser-test/services';
const browserErrors = new WeakMap();

async function createService(page, name, category = '', active = '1') {
    await page.getByRole('button', { name: 'Crear servicio', exact: true }).first().click();
    const panel = page.getByRole('dialog', { name: 'Crear servicio', exact: true });
    await panel.getByLabel('Nombre del servicio').fill(name);
    await panel.getByLabel('Descripción').fill('Corte con lavado y acabado');
    await panel.getByLabel('Precio ($)', { exact: true }).fill('28.50');
    await panel.getByLabel('Duración (minutos)', { exact: true }).fill('45');
    if (category) await panel.getByLabel('Categoría', { exact: true }).selectOption({ label: category });
    await panel.getByLabel('Estado', { exact: true }).selectOption(active);
    await panel.getByRole('button', { name: 'Crear servicio', exact: true }).click();
    await expect(page.locator('[data-service-row]').filter({ hasText: name })).toBeVisible();
}

async function openCategories(page) {
    await page.getByRole('button', { name: 'Categorías', exact: true }).click();
    return page.getByRole('dialog', { name: 'Administrar categorías', exact: true });
}

async function noOverflow(page) {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
}

test.beforeEach(async ({ page }) => {
    const errors = [];
    browserErrors.set(page, errors);
    page.on('pageerror', error => errors.push(error.message));
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed'], { env: process.env });
    await page.goto('/login');
    await page.getByLabel('Correo electrónico', { exact: true }).fill('weekly@example.test');
    await page.getByLabel('Contraseña', { exact: true }).fill('Browser-test-password!42');
    await page.getByRole('button', { name: 'Entrar', exact: true }).click();
    await page.waitForURL(/dashboard/);
    await page.goto(path);
    for (const name of ['Cerrar aviso de instalación', 'Cerrar aviso de notificaciones']) {
        const notice = page.getByRole('button', { name, exact: true });
        if (await notice.isVisible()) await notice.click();
    }
});

test.afterEach(async ({ page }) => {
    expect(browserErrors.get(page)).toEqual([]);
});

test('catalog search, filters, service forms and empty results work together', async ({ page }, testInfo) => {
    await expect(page.getByRole('dialog')).not.toBeVisible();
    let drawer = await openCategories(page);
    await drawer.getByLabel('Nueva categoría').fill('Cortes');
    await drawer.getByRole('button', { name: 'Crear categoría', exact: true }).click();
    drawer = page.getByRole('dialog', { name: 'Administrar categorías', exact: true });
    await expect(drawer).toBeVisible();
    await drawer.getByRole('button', { name: 'Volver al catálogo' }).click();
    await createService(page, 'Corte premium', 'Cortes');
    await createService(page, 'Barba pausada', '', '0');
    const row = page.locator('[data-service-row]').filter({ hasText: 'Corte premium' });
    await expect(row).toContainText('$28.50');
    await expect(row).toContainText('45 min');
    await row.getByRole('button', { name: 'Editar Corte premium' }).click();
    const edit = page.getByRole('dialog', { name: 'Editar servicio', exact: true });
    await edit.getByLabel('Nombre del servicio').fill('Corte premium actualizado');
    await edit.getByLabel('Precio ($)', { exact: true }).fill('32.00');
    await edit.getByRole('button', { name: 'Guardar cambios', exact: true }).click();
    await expect(page.locator('[data-service-row]').filter({ hasText: 'Corte premium actualizado' })).toContainText('$32.00');
    await noOverflow(page);
    await page.screenshot({ path: testInfo.outputPath('services-catalog.png'), fullPage: true });
    await expect(page.getByRole('button', { name: 'Aplicar filtros' })).toHaveCount(0);
    await page.evaluate(() => { window.servicesDocumentMarker = 'same-document'; });
    await page.getByRole('search', { name: 'Filtrar servicios' }).getByLabel('Buscar servicios', { exact: true }).fill('premium');
    await expect(page.locator('[data-service-row]')).toHaveCount(1);
    await expect(page.getByLabel('Buscar servicios', { exact: true })).toBeFocused();
    if (!testInfo.project.name.includes('mobile')) {
        await page.locator('thead').getByRole('link', { name: 'Precio' }).click();
        await expect(page.locator('[data-service-sort][aria-sort]')).toContainText('Precio');
        await expect(page).toHaveURL(/sort=price/);
        await expect(page.getByLabel('Buscar servicios', { exact: true })).toHaveValue('premium');
    }
    await page.getByRole('search', { name: 'Filtrar servicios' }).getByLabel('Categoría', { exact: true }).selectOption({ label: 'Cortes' });
    await page.getByRole('search', { name: 'Filtrar servicios' }).getByLabel('Estado', { exact: true }).selectOption('active');
    await expect(page.locator('[data-service-row]')).toHaveCount(1);
    await expect(page.locator('[data-service-row]')).toContainText('Corte premium actualizado');
    await page.getByRole('search', { name: 'Filtrar servicios' }).getByLabel('Buscar servicios', { exact: true }).fill('inexistente');
    await expect(page.getByRole('heading', { name: 'No encontramos servicios' })).toBeVisible();
    await page.getByRole('button', { name: 'Limpiar filtros', exact: true }).first().click();
    await expect(page.locator('[data-service-row]')).toHaveCount(3);
    await page.getByRole('search', { name: 'Filtrar servicios' }).getByLabel('Estado', { exact: true }).selectOption('inactive');
    await expect(page.locator('[data-service-row]')).toHaveCount(1);
    await expect(page.locator('[data-service-row]')).toContainText('Barba pausada');
    await expect(page).toHaveURL(/status=inactive/);
    expect(await page.evaluate(() => window.servicesDocumentMarker)).toBe('same-document');
    await page.locator('[data-service-row]').getByRole('button', { name: 'Editar Barba pausada' }).click();
    await expect(page.getByRole('dialog', { name: 'Editar servicio', exact: true })).toBeVisible();
    await page.keyboard.press('Escape');
    await openCategories(page);
    await expect(page.getByRole('dialog', { name: 'Administrar categorías', exact: true })).toBeVisible();
});

test('categories rename, reorder and confirm deletion without deleting services', async ({ page }, testInfo) => {
    let drawer = await openCategories(page);
    for (const name of ['Cortes', 'Barbas']) {
        await drawer.getByLabel('Nueva categoría').fill(name);
        await drawer.getByRole('button', { name: 'Crear categoría', exact: true }).click();
        await expect(drawer).toBeVisible();
    }
    await expect(drawer.getByRole('button', { name: 'Subir Cortes', exact: true })).toBeDisabled();
    await drawer.getByRole('button', { name: 'Subir Barbas', exact: true }).focus();
    await page.keyboard.press('Enter');
    await expect(drawer.locator('[data-category-row]').first()).toContainText('Barbas');
    await drawer.getByRole('button', { name: 'Editar categoría Barbas', exact: true }).click();
    await expect(drawer.getByLabel('Nombre de la categoría', { exact: true })).toBeFocused();
    await drawer.getByRole('button', { name: 'Cancelar', exact: true }).click();
    await expect(drawer.getByRole('button', { name: 'Editar categoría Barbas', exact: true })).toBeFocused();
    await drawer.getByRole('button', { name: 'Editar categoría Barbas', exact: true }).click();
    await drawer.getByLabel('Nombre de la categoría', { exact: true }).fill('Rituales de barba');
    await drawer.getByRole('button', { name: 'Guardar nombre', exact: true }).click();
    await expect(drawer.locator('[data-category-row]').first()).toContainText('Rituales de barba');
    await noOverflow(page);
    await page.screenshot({ path: testInfo.outputPath('services-categories.png'), fullPage: true });
    await drawer.getByRole('button', { name: 'Volver al catálogo' }).click();
    await createService(page, 'Barba ritual', 'Rituales de barba');
    drawer = await openCategories(page);
    await drawer.getByRole('button', { name: 'Eliminar categoría Rituales de barba', exact: true }).click();
    await expect(drawer.getByText('Los servicios se conservarán y quedarán sin categoría.', { exact: false })).toBeVisible();
    await drawer.getByRole('button', { name: 'Cancelar', exact: true }).click();
    await expect(drawer.getByRole('button', { name: 'Eliminar categoría Rituales de barba' })).toBeFocused();
    await drawer.getByRole('button', { name: 'Eliminar categoría Rituales de barba', exact: true }).click();
    await drawer.getByRole('button', { name: 'Sí, eliminar categoría', exact: true }).click();
    await expect(drawer.locator('[data-category-row]')).toHaveCount(1);
    await drawer.getByRole('button', { name: 'Volver al catálogo' }).click();
    await expect(page.locator('[data-service-row]').filter({ hasText: 'Barba ritual' })).toContainText('Sin categoría');
    const trigger = page.getByRole('button', { name: 'Categorías', exact: true });
    await trigger.click();
    await page.keyboard.press('Escape');
    await expect(drawer).not.toBeVisible();
    await expect(trigger).toBeFocused();
});

test('validation retains input and reopens the correct panel', async ({ page }, testInfo) => {
    await createService(page, 'Corte único');
    await page.getByRole('button', { name: 'Crear servicio', exact: true }).first().click();
    let panel = page.getByRole('dialog', { name: 'Crear servicio', exact: true });
    await panel.getByLabel('Nombre del servicio').fill('Corte único');
    await panel.getByLabel('Precio ($)', { exact: true }).fill('15');
    await panel.getByLabel('Duración (minutos)', { exact: true }).fill('30');
    await panel.getByRole('button', { name: 'Crear servicio', exact: true }).click();
    panel = page.getByRole('dialog', { name: 'Crear servicio', exact: true });
    await expect(panel).toBeVisible();
    await expect(panel.getByLabel('Nombre del servicio')).toHaveValue('Corte único');
    await expect(panel.getByLabel('Nombre del servicio')).toHaveAttribute('aria-invalid', 'true');
    await expect(panel.getByText('Revisa los campos indicados. No se guardaron los cambios.')).toBeVisible();
    await noOverflow(page);
    await page.screenshot({ path: testInfo.outputPath('services-form-validation.png'), fullPage: true });
    await panel.getByRole('button', { name: 'Cancelar', exact: true }).click();
    const drawer = await openCategories(page);
    await drawer.getByLabel('Nueva categoría').fill('Cortes');
    await drawer.getByRole('button', { name: 'Crear categoría', exact: true }).click();
    await drawer.getByLabel('Nueva categoría').fill('Cortes');
    await drawer.getByRole('button', { name: 'Crear categoría', exact: true }).click();
    await expect(drawer).toBeVisible();
    await expect(drawer.getByLabel('Nueva categoría')).toHaveValue('Cortes');
    await expect(drawer.getByText('No se guardó la categoría.', { exact: false })).toBeVisible();
    await expect(drawer.locator('[data-category-row]')).toHaveCount(1);
});


test('failed live filtering retains the catalog and retries without navigating', async ({ page }, testInfo) => {
    const originalCount = await page.locator('[data-service-row]').count();
    await page.evaluate(() => { window.servicesDocumentMarker = 'same-document'; });
    let releaseFailure;
    const failure = new Promise(resolve => { releaseFailure = resolve; });
    let requested;
    const requestStarted = new Promise(resolve => { requested = resolve; });
    let fail = true;
    await page.route('**/barbershops/weekly-browser-test/services?**', async route => {
        if (!route.request().isNavigationRequest() && fail) {
            fail = false;
            requested();
            await failure;
            await route.fulfill({ status: 503, contentType: 'text/html', body: 'Unavailable' });
        } else await route.continue();
    });
    await page.getByLabel('Buscar servicios', { exact: true }).fill('sin coincidencias');
    await requestStarted;
    await expect(page.locator('[data-service-results]')).toHaveAttribute('aria-busy', 'true');
    await expect(page.getByText('Actualizando servicios… Se muestran los resultados anteriores.')).toBeVisible();
    await expect(page.locator('[data-service-row]')).toHaveCount(originalCount);
    releaseFailure();
    await expect(page.getByText('No se pudo actualizar el catálogo. Se conservan los resultados anteriores.')).toBeVisible();
    await expect(page.locator('[data-service-row]')).toHaveCount(originalCount);
    await expect(page).toHaveURL(new RegExp('/services$'));
    await page.getByRole('button', { name: 'Reintentar', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'No encontramos servicios' })).toBeVisible();
    await expect(page).toHaveURL(/search=sin/);
    expect(await page.evaluate(() => window.servicesDocumentMarker)).toBe('same-document');
    await noOverflow(page);
    await page.screenshot({ path: testInfo.outputPath('services-live-empty.png'), fullPage: true });
});
