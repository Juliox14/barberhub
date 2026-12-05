import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

async function openBooking(page, scenario) {
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed', '--booking-personalization'], { env: process.env });
    let today;
    let target;
    await page.route('**/availability**', async (route) => {
        const url = new URL(route.request().url());
        const query = url.searchParams;
        if (query.has('end_date')) {
            const first = new Date(`${query.get('date')}T12:00:00Z`);
            const last = new Date(`${query.get('end_date')}T12:00:00Z`);
            const days = [];
            for (let day = new Date(first); day <= last; day.setUTCDate(day.getUTCDate() + 1)) {
                const date = day.toISOString().slice(0, 10);
                const available = date === target;
                days.push({
                    date,
                    available,
                    reason: available ? null : date === today ? scenario : 'no_slots',
                });
            }
            await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ days }) });
            return;
        }

        const date = query.get('date');
        const slots = date === target ? [{
            starts_at: `${target}T10:00`,
            barber_id: Number(query.get('barber_id')),
            barber_name: 'First test barber',
        }] : [];
        await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ slots }) });
    });
    await page.goto('/barbershops/weekly-browser-test/book');
    await expect(page.getByRole('heading', { name: 'Elige un profesional', exact: true })).toBeVisible();
    ({ today, target } = await page.locator('[name="date"]').evaluate((input) => {
        const today = input.min;
        const date = new Date(`${today}T12:00:00Z`);
        date.setUTCDate(1);
        date.setUTCMonth(date.getUTCMonth() + 2);
        return { today, target: date.toISOString().slice(0, 10) };
    }));
    return target;
}

async function selectsInitialFallback(page, scenario) {
    const target = await openBooking(page, scenario);
    await page.locator('.bh-public-barber-choice').nth(1).click();
    const service = page.locator('[data-service-list] input[name="service_id"]').first();
    await expect(service).toBeEnabled();
    await service.check();

    const date = page.locator('[name="date"]');
    await expect(date).toHaveValue(target);
    await expect(page.locator(`[data-date-options] button[data-date="${target}"]`)).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('[data-availability]')).toHaveAttribute('data-availability-state', 'ready');
    await expect(page.locator('[data-slot-list] input[name="slot"]')).toHaveCount(1);
    await expect(page.locator('[data-slot-list]')).toContainText('10:00');
}

test('closed today selects the next available date and loads its slots on desktop and mobile', async ({ page }, testInfo) => {
    await selectsInitialFallback(page, 'closed');
    await page.screenshot({ path: `/tmp/barvel-booking-next-available-closed-${testInfo.project.name}.png`, fullPage: true });
});

test('no-slots today selects the next available date and loads its slots on desktop and mobile', async ({ page }, testInfo) => {
    await selectsInitialFallback(page, 'no_slots');
    await page.screenshot({ path: `/tmp/barvel-booking-next-available-full-${testInfo.project.name}.png`, fullPage: true });
});
