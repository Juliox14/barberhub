import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

const dashboardPath = '/barbershops/weekly-browser-test/dashboard';

function seedDashboard() {
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed'], { env: process.env });
    execFileSync('php', ['tests/Browser/dashboard-seed.php', '--seed'], { env: process.env });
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
    seedDashboard();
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
    await expect(page.getByRole('heading', { name: 'Mi jornada', exact: true })).toBeVisible();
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
    seedDashboard();
    await signIn(page, 'dashboard.barber@example.test');
    await page.goto(dashboardPath);
    await closeMobileNotices(page, testInfo);

    await expect(page.getByRole('heading', { name: 'Mi jornada', exact: true })).toBeVisible();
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
    seedDashboard();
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
    releaseFailure();
    await expect(page.getByText(/No se pudo actualizar\. Se conserva el contenido actual\. Reintenta\./)).toBeVisible();
    await expect(page.getByText('Owner next customer', { exact: true })).toBeVisible();

    await page.getByRole('button', { name: 'Actualizar', exact: true }).click();
    await expect(page.getByText('Dashboard actualizado.', { exact: true })).toBeVisible();
    await expect(page.getByText('Owner next customer', { exact: true })).toBeVisible();
    expect(requests).toBe(2);
    await noHorizontalOverflow(page);
});

for (const role of ['owner', 'barber']) {
    test(`${role} dashboard adapts to tablet and laptop widths`, async ({ page }, testInfo) => {
        seedDashboard();
        await signIn(page, role === 'owner' ? 'weekly@example.test' : 'dashboard.barber@example.test');

        for (const width of [768, 1280]) {
            await page.setViewportSize({ width, height: 900 });
            await page.goto(dashboardPath);
            await closeMobileNotices(page);
            await expect(page.getByRole('heading', { name: role === 'owner' ? 'Resumen del negocio' : 'Mi jornada', exact: true })).toBeVisible();
            await noHorizontalOverflow(page);

            if (width < 1024) {
                await page.getByRole('button', { name: 'Abrir menú', exact: true }).click();
                await expect(page.getByRole('navigation', { name: 'Navegación de barbería' }).getByRole('link', { name: role === 'owner' ? 'Agenda' : 'Mi agenda', exact: true })).toBeInViewport();
                await page.keyboard.press('Escape');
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
