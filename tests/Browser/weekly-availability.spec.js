import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

const path = '/barbershops/weekly-browser-test/barber-availability';

async function openWeekly(page, testInfo) {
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
    }
    const region = testInfo.project.name === 'mobile'
        ? page.getByLabel('Horarios por barbero')
        : page.getByRole('region', { name: /Matriz semanal/ });
    await expect(region).toBeVisible();
    return { region, errors };
}

async function chooseAction(region, barber, action) {
    await region.getByRole('button', { name: `Acciones de ${barber}`, exact: true }).click();
    await region.getByRole('button', { name: action, exact: true }).click();
}

async function noOverflow(page) {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
}

test('direct selected-day saves preserve pending days and confirm appointment impacts', async ({ page }, testInfo) => {
    const { region, errors } = await openWeekly(page, testInfo);
    const editor = page.getByRole('dialog', { name: 'Editar horario', exact: true });
    const cell = (barber, day, value) => region.getByRole('button', { name: `${barber} · ${day}: ${value}`, exact: true });
    await expect(page.getByRole('button', { name: 'Guardar cambios', exact: true })).toHaveCount(0);
    await expect(page.getByText('Horas semanales', { exact: true })).toBeVisible();
    await expect(region.getByText('Inactive test barber')).toHaveCount(0);
    await expect(region.getByRole('button', { name: /Domingo/ })).toHaveCount(0);
    await expect(cell('First test barber', 'Martes', 'Día libre')).toBeVisible();
    await noOverflow(page);
    await page.screenshot({ path: testInfo.outputPath('weekly-initial.png'), fullPage: true });

    await cell('First test barber', 'Miércoles', 'Sin configurar').click();
    await expect(editor.getByRole('checkbox', { name: /Miércoles/ })).toBeChecked();
    await expect(editor.getByRole('checkbox', { name: /Lunes/ })).not.toBeChecked();
    await expect(editor.getByRole('button', { name: 'Guardar horario', exact: true })).toBeVisible();
    await editor.getByRole('button', { name: 'Seleccionar todos', exact: true }).click();
    await expect(editor.getByRole('checkbox', { checked: true })).toHaveCount(6);
    await editor.getByRole('button', { name: 'Deseleccionar todos', exact: true }).click();
    await expect(editor.getByRole('checkbox', { checked: true })).toHaveCount(0);
    await editor.getByRole('checkbox', { name: /Miércoles/ }).check();
    await editor.getByRole('checkbox', { name: /Jueves/ }).check();
    await expect(editor.getByRole('button', { name: 'Guardar 2 días', exact: true })).toBeVisible();
    await editor.getByLabel('Entrada', { exact: true }).fill('10:00');
    await page.screenshot({ path: testInfo.outputPath('weekly-editor.png'), fullPage: true });
    await editor.getByRole('button', { name: 'Guardar 2 días', exact: true }).click();
    await expect(editor).toBeHidden();
    await expect(cell('First test barber', 'Miércoles', '10:00 – 18:00')).toBeVisible();
    await expect(cell('First test barber', 'Jueves', '10:00 – 18:00')).toBeVisible();
    await expect(cell('First test barber', 'Viernes', 'Sin configurar')).toBeVisible();
    await expect(page.getByLabel('Resumen semanal')).toContainText('25 h');
    const coverage = testInfo.project.name === 'desktop'
        ? region.locator('tfoot')
        : region.getByRole('region', { name: 'Cobertura semanal' });
    await expect(coverage).toContainText('1 barberos · 8 h');
    const tuesdayCoverage = testInfo.project.name === 'desktop' ? coverage.locator('td').nth(1) : coverage.locator('li').nth(1);
    await expect(tuesdayCoverage).toContainText('0 barberos · 0 h');
    await expect(tuesdayCoverage.getByText('Sin cobertura en día de apertura')).toBeVisible();
    await expect(page.locator('.bh-notifications .bh-alert').filter({ hasText: /guardad/i })).toBeVisible();
    await page.reload();
    await expect(cell('First test barber', 'Miércoles', '10:00 – 18:00')).toBeVisible();
    await expect(cell('Second test barber', 'Miércoles', 'Sin configurar')).toBeVisible();

    await cell('First test barber', 'Lunes', '09:00 – 18:00').click();
    await editor.getByLabel('Entrada', { exact: true }).fill('10:00');
    await editor.getByRole('button', { name: 'Guardar horario', exact: true }).click();
    const conflicts = editor.getByRole('region', { name: 'Hay citas fuera del nuevo horario', exact: true });
    await expect(conflicts).toBeVisible();
    await expect(editor).toBeVisible();
    await expect(conflicts.getByText('09:00 – 09:30', { exact: true })).toBeVisible();
    await expect(cell('First test barber', 'Lunes', '09:00 – 18:00')).toHaveCount(1);
    await editor.getByRole('button', { name: 'Volver a revisar', exact: true }).click();
    await expect(editor).toBeVisible();
    await expect(editor.getByLabel('Entrada', { exact: true })).toHaveValue('10:00');
    await editor.getByRole('button', { name: 'Guardar horario', exact: true }).click();
    await editor.getByRole('button', { name: 'Guardar y conservar las citas', exact: true }).click();
    await expect(conflicts).toBeHidden();
    await expect(editor).toBeHidden();
    await expect(cell('First test barber', 'Lunes', '10:00 – 18:00')).toBeVisible();
    await page.screenshot({ path: testInfo.outputPath('weekly-saved.png'), fullPage: true });
    if (testInfo.project.name === 'desktop') {
        await expect(region.locator('thead th').first()).toHaveCSS('position', 'sticky');
        await expect(region.locator('tbody th').first()).toHaveCSS('position', 'sticky');
        const lineCount = await cell('First test barber', 'Lunes', '10:00 – 18:00').locator('.weekly-cell-hours > span').evaluateAll(spans => new Set(spans.map(span => Math.round(span.getBoundingClientRect().top))).size);
        expect(lineCount).toBe(1);
    }
    await noOverflow(page);
    expect(errors).toEqual([]);
});

test('row actions are scoped to their barber and copy skips source pending days', async ({ page }, testInfo) => {
    const { region, errors } = await openWeekly(page, testInfo);
    const editor = page.getByRole('dialog', { name: 'Editar horario', exact: true });
    await chooseAction(region, 'Second test barber', 'Editar semana');
    await expect(editor.getByRole('checkbox', { checked: true })).toHaveCount(6);
    await editor.getByRole('button', { name: 'Volver', exact: true }).click();
    await chooseAction(region, 'Second test barber', 'Usar horario de apertura');
    await expect(editor.getByRole('checkbox', { checked: true })).toHaveCount(6);
    await editor.getByRole('button', { name: 'Guardar 6 días', exact: true }).click();
    await expect(editor).toBeHidden();
    await expect(region.getByRole('button', { name: 'Second test barber · Sábado: 10:00 – 16:00', exact: true })).toBeVisible();
    await expect(region.getByRole('button', { name: 'First test barber · Miércoles: Sin configurar', exact: true })).toBeVisible();
    await chooseAction(region, 'Second test barber', 'Copiar horario de otro barbero');
    const copy = page.getByRole('dialog', { name: /Copiar horario/ });
    await copy.getByLabel('Copiar de', { exact: true }).selectOption({ label: 'First test barber' });
    await copy.getByRole('button', { name: /Copiar|Guardar/ }).last().click();
    await expect(copy).toBeHidden();
    await expect(editor).toBeVisible();
    await expect(editor.getByRole('button', { name: 'Guardar 2 días', exact: true })).toBeVisible();
    await editor.getByRole('button', { name: 'Guardar 2 días', exact: true }).click();
    await expect(editor).toBeHidden();
    await expect(region.getByRole('button', { name: 'Second test barber · Martes: Día libre', exact: true })).toBeVisible();
    await expect(region.getByRole('button', { name: 'Second test barber · Miércoles: 09:00 – 18:00', exact: true })).toBeVisible();
    await chooseAction(region, 'Second test barber', 'Establecer días libres');
    await expect(editor.getByLabel('Día libre', { exact: true })).toBeChecked();
    await editor.getByRole('button', { name: 'Guardar 6 días', exact: true }).click();
    await expect(editor).toBeHidden();
    await expect(region.getByRole('button', { name: 'Second test barber · Lunes: Día libre', exact: true })).toBeVisible();
    await expect(region.getByRole('button', { name: 'First test barber · Lunes: 09:00 – 18:00', exact: true })).toBeVisible();
    await noOverflow(page);
    expect(errors).toEqual([]);
});

test('failed saves retain input and block duplicate submissions', async ({ page }, testInfo) => {
    const { region, errors } = await openWeekly(page, testInfo);
    const editor = page.getByRole('dialog', { name: 'Editar horario', exact: true });
    await region.getByRole('button', { name: 'First test barber · Miércoles: Sin configurar', exact: true }).click();
    let writes = 0;
    page.on('request', request => { if (request.method() === 'PUT') writes += 1; });
    await editor.getByLabel('Entrada', { exact: true }).fill('08:00');
    await editor.getByRole('button', { name: 'Guardar horario', exact: true }).click();
    await expect(editor.getByText('El horario debe respetar la apertura de todos los días seleccionados.', { exact: true })).toBeVisible();
    expect(writes).toBe(0);
    await editor.getByLabel('Entrada', { exact: true }).fill('10:30');
    let heldRoute;
    let requests = 0;
    await page.route('**/barber-availability/week/partial', route => {
        requests += 1;
        heldRoute = route;
    });
    const save = editor.getByRole('button', { name: 'Guardar horario', exact: true });
    await save.click();
    await expect.poll(() => requests).toBe(1);
    await expect(editor.getByRole('button', { name: /Guardando|Guardar horario/ })).toBeDisabled();
    await editor.getByRole('button', { name: /Guardando|Guardar horario/ }).evaluate(button => button.click());
    expect(requests).toBe(1);
    await heldRoute.fulfill({ status: 422, contentType: 'application/json', body: JSON.stringify({ message: 'Revisa los horarios.', errors: { rows: ['El horario no se pudo guardar.'] } }) });
    await expect(editor).toBeVisible();
    await expect(editor.getByLabel('Entrada', { exact: true })).toHaveValue('10:30');
    await expect(editor.getByRole('button', { name: 'Guardar horario', exact: true })).toBeEnabled();
    await expect(page.getByText('El horario no se pudo guardar.', { exact: true }).first()).toBeVisible();
    await expect(region.getByRole('button', { name: 'First test barber · Miércoles: Sin configurar', exact: true })).toHaveCount(1);
    await page.unroute('**/barber-availability/week/partial');
    await save.click();
    await expect(editor).toBeHidden();
    await expect(region.getByRole('button', { name: 'First test barber · Miércoles: 10:30 – 18:00', exact: true })).toBeVisible();
    expect(errors).toEqual([]);
});
