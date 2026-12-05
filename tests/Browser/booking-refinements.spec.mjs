import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

async function openBooking(page) {
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed', '--booking-personalization'], { env: process.env });
    await page.goto('/barbershops/weekly-browser-test/book');
    await expect(page.getByRole('heading', { name: 'Elige un profesional', exact: true })).toBeVisible();
}

test('barber focus stays circular and delayed services show currency-ready skeletons on desktop and mobile', async ({ page }, testInfo) => {
    const mobile = testInfo.project.name.toLowerCase().includes('mobile');
    const viewport = mobile ? 'mobile' : 'desktop';
    await page.setViewportSize(mobile ? { width: 390, height: 844 } : { width: 1440, height: 1000 });
    await openBooking(page);

    let releaseServices;
    const gate = new Promise((resolve) => { releaseServices = resolve; });
    let responseReady;
    const receivedResponse = new Promise((resolve) => { responseReady = resolve; });
    await page.route('**/barbershops/weekly-browser-test/book?barber_id=any', async (route) => {
        const response = await route.fetch();
        const payload = await response.json();
        responseReady(payload);
        await gate;
        await route.fulfill({ response, json: payload });
    });

    const anyBarber = page.locator('.bh-public-barber-choice--any');
    const anyRadio = anyBarber.locator('input[name="barber_id"]');
    let payload;
    const serviceList = page.locator('[data-service-list]');
    try {
        for (let tab = 0; tab < 6; tab++) {
            await page.keyboard.press('Tab');
            if (await anyRadio.evaluate((input) => input === document.activeElement)) {
                break;
            }
        }
        await expect(anyRadio).toBeFocused();
        await expect(anyBarber.locator('.bh-public-barber-choice__avatar')).toHaveCSS('outline-color', 'rgb(22, 131, 74)');
        await page.keyboard.press('Space');
        await expect(anyRadio).toBeChecked();
        await expect(anyBarber.locator('.bh-public-barber-choice__avatar')).toHaveCSS('border-color', 'rgb(22, 131, 74)');
        await expect(anyBarber).toHaveCSS('outline-style', 'none');

        payload = await receivedResponse;
        await expect(serviceList).toHaveAttribute('aria-busy', 'true');
        await expect(serviceList.locator('.bh-public-service-skeleton')).toHaveCount(3);
        await expect(serviceList.locator('.bh-public-service-skeleton').first()).toBeVisible();
        await expect(page.locator('[data-service-loading]')).toHaveText('Cargando servicios disponibles…');
        await expect(page.locator('[data-service-fieldset]')).toHaveAttribute('disabled', '');
        await expect(serviceList.locator('input[name="service_id"]')).toHaveCount(0);
        if (mobile) {
            await expect(page.locator('[data-booking-wizard]')).toHaveAttribute('data-wizard-step', '2');
            await expect(page.locator('[data-step-panel="2"]')).toBeVisible();
        }
        expect(payload.services[0].price).not.toMatch(/^\$/);
        await page.screenshot({ path: `/tmp/barvel-booking-refinements-loading-${viewport}.png`, fullPage: true });
    } finally {
        releaseServices();
    }

    await expect(serviceList.locator('.bh-public-service-skeleton')).toHaveCount(0);
    await expect(page.locator('[data-service-loading]')).toBeHidden();
    await expect(page.locator('[data-service-fieldset]')).not.toHaveAttribute('disabled');
    const fromService = payload.services.find(({ price_from }) => price_from !== undefined && price_from !== null && price_from !== '');
    expect(fromService).toBeDefined();
    const fromCard = serviceList.locator(`label:has(input[value="${fromService.id}"])`);
    await expect(fromCard.locator('.bh-public-service__price')).toHaveText(`Desde $${fromService.price_from}`);
    await expect(fromCard.locator('input[name="service_id"]')).toHaveAttribute('data-service-price-from', fromService.price_from);
    await expect(fromCard.locator('input[name="service_id"]')).toHaveAttribute('data-service-price', fromService.price);
    expect(fromService.price).not.toMatch(/^\$/);
    expect(fromService.price_from).not.toMatch(/^\$/);

    const service = fromCard.locator('input[name="service_id"]');
    await expect(service).toBeEnabled();
    await service.check();
    await expect(page.locator('#booking-details [data-booking-price]').first()).toContainText('$');
    await expect(page.locator('.bh-public-mobile-bar [data-booking-price]')).toContainText('$');

    if (mobile) {
        await page.locator('[data-wizard-back]').click();
        await expect(page.locator('[data-step-panel="1"]')).toBeVisible();
    }
    const barber = page.locator('.bh-public-barber-choice').nth(1);
    await barber.click();
    await expect(barber.locator('input[name="barber_id"]')).toBeChecked();
    await expect(barber.locator('.bh-public-barber-choice__avatar')).toHaveCSS('border-color', 'rgb(22, 131, 74)');
    await expect(barber).toHaveCSS('outline-style', 'none');
    await expect(serviceList).toHaveAttribute('aria-busy', 'false');
    if (mobile) {
        await page.locator('[data-wizard-back]').click();
        await expect(barber).toBeVisible();
    }
    await page.screenshot({ path: `/tmp/barvel-booking-refinements-${viewport}.png`, fullPage: true });
});
