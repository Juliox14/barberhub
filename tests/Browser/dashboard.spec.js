import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

const dashboardPath = '/barbershops/weekly-browser-test/dashboard';

async function seedDashboard(page, scenario = 'next') {
    const env = { ...process.env, BARVEL_DASHBOARD_SCENARIO: scenario };
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed'], { env });
    const fixture = JSON.parse(execFileSync('php', ['tests/Browser/dashboard-seed.php', '--seed'], { env }).toString());
    await page.clock.setFixedTime(new Date(fixture.now));
    return fixture;
}

async function signIn(page, email) {
    await page.goto('/login');
    await page.getByLabel('Correo electrónico', { exact: true }).fill(email);
    await page.getByLabel('Contraseña', { exact: true }).fill('Browser-test-password!42');
    await page.getByRole('button', { name: 'Entrar', exact: true }).click();
    await page.waitForURL(/dashboard/);
}

async function closeMobileNotices(page) {
    for (const name of ['Cerrar aviso de instalación', 'Cerrar aviso de notificaciones']) {
        const button = page.getByRole('button', { name, exact: true });
        if (await button.isVisible().catch(() => false)) {
            await button.click();
        }
    }
}

async function noHorizontalOverflow(page) {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
}

async function assertKeyboardFocus(page, locator) {
    await locator.focus();
    await page.keyboard.press('Tab');
    expect(await page.evaluate(() => document.activeElement?.matches(':focus-visible') ?? false)).toBe(true);
}

test('owner sees business operations and can switch to a personal workday on desktop and mobile', async ({ page }, testInfo) => {
    await seedDashboard(page);
    await signIn(page, 'weekly@example.test');
    await page.goto(dashboardPath);
    await closeMobileNotices(page, testInfo);

    await expect(page.getByRole('heading', { name: 'Resumen del negocio', exact: true })).toBeVisible();
    await expect(page.getByRole('region', { name: 'Equipo de hoy' }).getByRole('heading', { name: 'Equipo de hoy', exact: true })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Próximas citas', exact: true })).toBeVisible();
    const tenantNavigation = page.getByRole('navigation', { name: 'Navegación de barbería' });
    await expect(tenantNavigation.getByText('Operación', { exact: true })).toBeVisible();
    for (const label of ['Inicio', 'Agenda', 'Clientes', 'Equipo', 'Disponibilidad']) {
        await expect(tenantNavigation.getByRole('link', { name: label, exact: true })).toBeVisible();
    }
    await expect(tenantNavigation.getByText('Negocio', { exact: true })).toBeVisible();
    await expect(page.getByText('Owner next customer', { exact: true })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Mi jornada', exact: true })).toBeVisible();
    await expect(page.getByText('Ingresos cobrados', { exact: true })).toHaveCount(0);
    await expect(page.getByText('UTC', { exact: true })).toHaveCount(0);
    await noHorizontalOverflow(page);

    await page.getByRole('link', { name: 'Mi jornada', exact: true }).click();
    await expect(page.getByRole('heading', { name: '¡Hola, Browser!', exact: true })).toBeVisible();
    await expect(page.getByRole('navigation', { name: 'Cambiar vista del dashboard' }).getByRole('link', { name: 'Mi jornada', exact: true })).toHaveAttribute('aria-current', 'page');
    await expect(page.locator('#next-appointment-heading')).toHaveText('Owner next customer');
    const nextAppointment = page.getByRole('region', { name: 'Owner next customer' });
    await expect(nextAppointment.getByText('Precio del servicio: $45.00', { exact: true })).toBeVisible();
    await assertKeyboardFocus(page, page.getByRole('link', { name: 'Ver cita', exact: true }));
    const detailsLink = page.getByRole('link', { name: 'Ver detalles', exact: true });
    await expect(detailsLink).toHaveAttribute('href', /appointment=\d+/);
    await detailsLink.click();
    await expect(page.getByRole('heading', { name: 'Detalles de la cita', exact: true })).toBeVisible();
    await noHorizontalOverflow(page);
});

test('barber sees the next personal appointment without administrative content on desktop and mobile', async ({ page }, testInfo) => {
    await seedDashboard(page);
    await signIn(page, 'dashboard.barber@example.test');
    await page.goto(dashboardPath);
    await closeMobileNotices(page, testInfo);

    await expect(page.getByRole('heading', { name: '¡Hola, Browser!', exact: true })).toBeVisible();
    await expect(page.getByText('Mi jornada', { exact: true })).toBeVisible();
    await expect(page.locator('#next-appointment-heading')).toHaveText('Personal next customer');
    const tenantNavigation = page.getByRole('navigation', { name: 'Navegación de barbería' });
    await expect(tenantNavigation.getByText('Mi trabajo', { exact: true })).toBeVisible();
    for (const label of ['Inicio', 'Mi agenda', 'Mis clientes', 'Mis servicios', 'Mi perfil']) {
        await expect(tenantNavigation.getByRole('link', { name: label, exact: true })).toBeVisible();
    }
    for (const label of ['Clientes', 'Equipo', 'Disponibilidad', 'Horarios', 'Servicios']) {
        await expect(tenantNavigation.getByRole('link', { name: label, exact: true })).toHaveCount(0);
    }
    await expect(page.getByText('Comienza en', { exact: false })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Equipo de hoy', exact: true })).toHaveCount(0);
    await expect(page.getByRole('heading', { name: 'Requiere atención', exact: true })).toHaveCount(0);
    await expect(page.getByText('Owner next customer', { exact: true })).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Equipo', exact: true })).toHaveCount(0);
    await expect(page.getByText('UTC', { exact: true })).toHaveCount(0);
    await assertKeyboardFocus(page, page.getByRole('link', { name: 'Ver detalles', exact: true }));
    await page.getByRole('link', { name: 'Ver detalles', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Detalles de la cita', exact: true })).toBeVisible();
    await noHorizontalOverflow(page);
});

test('dashboard refresh keeps server-rendered content on failure and succeeds on retry', async ({ page }, testInfo) => {
    await seedDashboard(page);
    await signIn(page, 'weekly@example.test');
    await page.goto(dashboardPath);
    await closeMobileNotices(page, testInfo);
    await expect(page.getByText('Owner next customer', { exact: true })).toBeVisible();

    let requests = 0;
    let releaseFailure;
    let held = false;
    await page.route('**/barbershops/weekly-browser-test/dashboard**', async route => {
        if (route.request().method() !== 'GET') {
            await route.continue();
            return;
        }
        requests += 1;
        if (requests === 1) {
            held = true;
            await new Promise(resolve => { releaseFailure = resolve; });
            await route.fulfill({ status: 503, contentType: 'text/html', body: '<p>Unavailable</p>' });
            return;
        }
        await route.continue();
    });

    await page.getByRole('button', { name: 'Actualizar', exact: true }).click();
    await expect.poll(() => held).toBe(true);
    await expect(page.getByText('Actualizando la jornada… El contenido actual sigue disponible.', { exact: true })).toBeVisible();
    await expect(page.locator('[data-dashboard-content]')).toHaveAttribute('aria-busy', 'true');
    await expect(page.getByRole('button', { name: 'Actualizando…', exact: true })).toBeDisabled();
    await page.screenshot({ path: testInfo.outputPath('business-loading.png'), fullPage: true });
    releaseFailure();
    await expect(page.getByText(/No se pudo actualizar\. Se conserva el contenido actual\. Reintenta\./)).toBeVisible();
    await expect(page.getByText('Owner next customer', { exact: true })).toBeVisible();
    await page.screenshot({ path: testInfo.outputPath('business-refresh-error.png'), fullPage: true });

    await page.getByRole('button', { name: 'Actualizar', exact: true }).click();
    await expect(page.getByText('Dashboard actualizado.', { exact: true })).toBeVisible();
    await expect(page.getByText('Owner next customer', { exact: true })).toBeVisible();
    expect(requests).toBe(2);
    await noHorizontalOverflow(page);
});

for (const role of ['owner', 'barber']) {
    test(`${role} dashboard adapts to tablet and laptop widths`, async ({ page }, testInfo) => {
        await seedDashboard(page);
        await signIn(page, role === 'owner' ? 'weekly@example.test' : 'dashboard.barber@example.test');

        for (const width of [768, 1280]) {
            await page.setViewportSize({ width, height: 900 });
            await page.goto(dashboardPath);
            await closeMobileNotices(page);
            await expect(page.getByRole('heading', { name: role === 'owner' ? 'Resumen del negocio' : '¡Hola, Browser!', exact: true })).toBeVisible();
            if (role === 'barber') {
                await expect(page.getByText('Mi jornada', { exact: true })).toBeVisible();
            }
            await noHorizontalOverflow(page);

            if (width < 1024) {
                await page.getByRole('button', { name: 'Abrir menú', exact: true }).click();
                await expect(page.getByRole('navigation', { name: 'Navegación de barbería' }).getByRole('link', { name: role === 'owner' ? 'Agenda' : 'Mi agenda', exact: true })).toBeInViewport();
                await page.keyboard.press('Escape');
                await expect(page.getByRole('navigation', { name: 'Navegación de barbería' }).getByRole('link', { name: role === 'owner' ? 'Agenda' : 'Mi agenda', exact: true })).not.toBeInViewport();
                await expect(page.getByRole('button', { name: 'Abrir menú', exact: true })).toBeFocused();
            } else {
                await page.getByRole('button', { name: 'Contraer menú lateral', exact: true }).click();
                await expect(page.getByRole('button', { name: 'Expandir menú lateral', exact: true })).toBeVisible();
                await noHorizontalOverflow(page);
                await page.getByRole('button', { name: 'Expandir menú lateral', exact: true }).click();
            }

            await page.screenshot({ path: testInfo.outputPath(`${role}-${width}.png`), fullPage: true });
        }
    });
}

const personalScenarios = {
    next: 'Personal next customer',
    current: 'Personal current customer',
    finished: 'Jornada finalizada',
    off: 'Día libre',
    zero: 'Disponibilidad restante',
    multiple: 'Personal current customer',
    stale: 'Cita pendiente de actualizar',
};

for (const [scenario, title] of Object.entries(personalScenarios)) {
    test(`personal scenario ${scenario} keeps the reference hierarchy and real state`, async ({ page }, testInfo) => {
        const fixture = await seedDashboard(page, scenario);
        await signIn(page, 'dashboard.barber@example.test');
        await page.goto(dashboardPath);
        await closeMobileNotices(page);
        await expect(page.locator('#next-appointment-heading')).toHaveText(title);
        const agenda = page.getByRole('region', { name: 'Mi agenda de hoy' });
        const progress = page.getByRole('progressbar', { name: 'Completadas', exact: true });
        if (['finished', 'off', 'zero'].includes(scenario)) {
            await expect(progress).toHaveCount(0);
            await expect(agenda.getByRole('heading', { name: /Hoy no|Todavía no/ })).toBeVisible();
        }
        if (['finished', 'off'].includes(scenario)) {
            await expect(page.getByRole('link', { name: 'Ver agenda', exact: true })).toHaveAttribute('href', new RegExp('date=' + fixture.next_working_date));
            await expect(agenda.getByRole('link', { name: 'Abrir agenda', exact: true })).toHaveAttribute('href', new RegExp('date=' + fixture.next_working_date));
        }
        if (scenario === 'multiple') {
            await expect(progress).toHaveAttribute('aria-valuenow', '25');
            await expect(agenda.getByRole('article')).toHaveCount(6);
            await expect(page.getByRole('button', { name: 'Google Calendar conectado', exact: true })).toHaveCount(1);
        } else {
            await expect(page.getByRole('button', { name: 'Conectar Google Calendar', exact: true })).toHaveCount(1);
        }
        await expect(page.getByRole('navigation', { name: 'Accesos de mi trabajo' }).getByRole('link', { name: /Google Calendar/ })).toHaveCount(0);
        const positions = await page.locator('[data-dashboard-content]').evaluate(root => {
            const top = selector => root.querySelector(selector).getBoundingClientRect().top;
            return [
                top('[aria-labelledby="next-appointment-heading"]'),
                top('[aria-labelledby="personal-agenda-heading"]'),
                top('[aria-label="Resumen de mi jornada"]'),
                top('[aria-label="Accesos de mi trabajo"]'),
            ];
        });
        expect(positions).toEqual([...positions].sort((left, right) => left - right));
        await noHorizontalOverflow(page);
        await page.screenshot({ path: testInfo.outputPath(`personal-${scenario}.png`), fullPage: true });
    });
}

for (const scenario of ['stale', 'multiple']) {
    test(`business scenario ${scenario} reconciles appointment totals and prioritizes attention`, async ({ page }, testInfo) => {
        const fixture = await seedDashboard(page, scenario);
        await signIn(page, 'weekly@example.test');
        await page.goto(dashboardPath);
        await closeMobileNotices(page);
        const attention = page.getByRole('region', { name: /Requiere atención/ });
        await expect(attention).toBeVisible();
        await expect(attention.getByRole('link', { name: /ya terminó sin actualizarse/ })).toHaveAttribute('href', /appointment=\d+/);
        await expect(page.getByText(/Desglose de hoy:/)).toContainText('1 sin actualizar');
        const team = page.getByRole('region', { name: 'Equipo de hoy', exact: true });
        await expect(team.getByText('Disponible', { exact: true }).first()).toBeVisible();
        await expect(team.getByText('Fuera de horario', { exact: true })).toBeVisible();
        await expect(page.getByText(/no tiene registros de pago/)).toHaveCount(0);
        await noHorizontalOverflow(page);
        await page.screenshot({ path: testInfo.outputPath(`business-${scenario}.png`), fullPage: true });
    });
}

test('Calendar dialog owns Escape before the underlying mobile sidebar', async ({ page }) => {
    await seedDashboard(page);
    await signIn(page, 'dashboard.barber@example.test');
    await page.goto(dashboardPath);
    await closeMobileNotices(page);
    const mobile = page.viewportSize().width < 1024;
    if (mobile) {
        await page.getByRole('button', { name: 'Abrir menú', exact: true }).click();
    }
    await page.getByRole('button', { name: 'Conectar Google Calendar', exact: true }).click();
    const dialog = page.getByRole('dialog');
    await expect(dialog).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(dialog).not.toBeVisible();
    if (mobile) {
        const agenda = page.getByRole('navigation', { name: 'Navegación de barbería' }).getByRole('link', { name: 'Mi agenda', exact: true });
        await expect(agenda).toBeInViewport();
        await page.keyboard.press('Escape');
        await expect(agenda).not.toBeInViewport();
        await expect(page.getByRole('button', { name: 'Abrir menú', exact: true })).toBeFocused();
    }
});
