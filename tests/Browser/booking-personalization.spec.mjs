import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

async function openPublicBooking(page) {
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed', '--booking-personalization'], { env: process.env });
    await page.goto('/barbershops/weekly-browser-test/book');
    await expect(page.getByRole('heading', { name: 'Elige un profesional', exact: true })).toBeVisible();
}

async function noHorizontalOverflow(page) {
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(
        await page.evaluate(() => document.documentElement.clientWidth),
    );
}

async function chooseNextMonday(page) {
    const targetDate = await page.locator('[name="date"]').evaluate((input) => {
        const date = new Date(`${input.min}T12:00:00Z`);
        date.setUTCDate(date.getUTCDate() + ((8 - date.getUTCDay()) % 7 || 7));
        return date.toISOString().slice(0, 10);
    });
    const calendar = page.locator('[data-calendar-grid]');
    const datePicker = page.locator('[data-date-picker]');
    if (await datePicker.getAttribute('open') === null) {
        await datePicker.locator('summary').click();
    }
    await expect(calendar).toBeVisible();
    for (let attempt = 0; attempt < 2; attempt++) {
        const monday = calendar.locator(`button[data-date="${targetDate}"]`);
        if (await monday.count() === 1) {
            break;
        }
        const nextMonth = page.locator('[data-calendar-move="1"]');
        await expect(nextMonth).toBeEnabled();
        await nextMonth.click();
    }
    const monday = calendar.locator(`button[data-date="${targetDate}"]`);
    await expect(monday).toHaveCount(1);
    await expect(monday).toBeEnabled();
    await monday.click();
    await expect(page.locator('[data-availability]')).toHaveAttribute('data-availability-state', 'ready');
    await expect(page.locator('[data-slot-list] input[name="slot"]')).not.toHaveCount(0);
}

test('horizontal professional picker is keyboard accessible and Cualquiera finds a real slot on desktop and mobile', async ({ page }, testInfo) => {
    await openPublicBooking(page);
    const radios = page.locator('input[type="radio"][name="barber_id"]');
    const next = page.locator('[data-wizard-next]');
    await expect(radios).toHaveCount(3);
    for (const radio of await radios.all()) {
        await expect(radio).not.toBeChecked();
    }
    if (testInfo.project.name === 'mobile') {
        await expect(next).toBeDisabled();
    }
    await noHorizontalOverflow(page);

    const firstBarber = radios.nth(1);
    await firstBarber.focus();
    await page.keyboard.press('Space');
    await expect(firstBarber).toBeChecked();
    await expect(page.locator('[data-service-list] input[name="service_id"]')).toHaveCount(1);
    if (testInfo.project.name === 'mobile') {
        await expect(page.locator('[data-booking-wizard]')).toHaveAttribute('data-wizard-step', '2');
        await page.locator('[data-wizard-back]').click();
    }

    const anyBarber = page.locator('.bh-public-barber-choice--any');
    await anyBarber.click();
    await expect(radios.first()).toBeChecked();
    await expect(page.locator('[data-service-list] input[name="service_id"]')).toHaveCount(2);
    await expect(page.locator('[data-service-list]')).toContainText('Second barber only service');
    if (testInfo.project.name === 'mobile') {
        await page.locator('[data-wizard-back]').click();
        await expect(page.locator('[data-booking-wizard]')).toHaveAttribute('data-wizard-step', '1');
    }

    const avatar = anyBarber.locator('.bh-public-barber-choice__avatar');
    await expect(anyBarber).toBeVisible();
    await expect(anyBarber.locator('.bh-public-barber-choice__check')).toBeVisible();
    await expect(anyBarber.locator('.bh-public-barber-choice__name')).toHaveCSS('font-weight', '700');
    await expect(avatar).toHaveCSS('border-color', 'rgb(22, 131, 74)');
    await noHorizontalOverflow(page);
    await page.screenshot({ path: `/tmp/barvel-booking-personalization-${testInfo.project.name}.png`, fullPage: true });

    if (testInfo.project.name === 'mobile') {
        await expect(next).toBeEnabled();
        await next.click();
        await expect(page.locator('[data-booking-wizard]')).toHaveAttribute('data-wizard-step', '2');
    }
    const service = page.locator('[data-service-list] input[name="service_id"]').first();
    const serviceChoice = service.locator('xpath=..');
    await expect(serviceChoice).toContainText('Desde');
    await service.check();
    if (testInfo.project.name === 'mobile') {
        await expect(next).toBeEnabled();
        await next.click();
        await expect(page.locator('[data-booking-wizard]')).toHaveAttribute('data-wizard-step', '3');
    }
    await chooseNextMonday(page);

    const slot = page.locator('[data-slot-list] input[name="slot"]').first();
    const slotLabel = slot.locator('xpath=..');
    const assignedProfessionalNode = slotLabel.locator('span > small');
    await expect(assignedProfessionalNode).toHaveCount(1);
    const assignedProfessional = (await assignedProfessionalNode.textContent()).trim();
    const exactPrice = await slot.getAttribute('data-price');
    expect(exactPrice).toBeTruthy();
    await slot.check();
    if (testInfo.project.name === 'mobile') {
        await expect(next).toBeEnabled();
        await next.click();
        await expect(page.locator('[data-booking-wizard]')).toHaveAttribute('data-wizard-step', '4');
    }
    await expect(page.locator('#booking-details')).toBeVisible();
    await expect(page.locator('#booking-details [data-booking-barber]')).toHaveText(assignedProfessional);
    await expect(page.locator('#booking-details [data-booking-price]').first()).toHaveText(exactPrice);
    await expect(page.locator('#booking-details [data-booking-price]').last()).toHaveText(exactPrice);
    await expect(page.locator('#booking-details [data-booking-service]')).toHaveText((await service.getAttribute('data-service-name')));
    await noHorizontalOverflow(page);
    await page.screenshot({ path: `/tmp/barvel-booking-personalization-${testInfo.project.name}-summary.png`, fullPage: true });
});
