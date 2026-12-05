import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

const booking = '/barbershops/weekly-browser-test/book';
const frame = (page) => page.frameLocator('[data-booking-auth-frame]');

async function openLogin(page) {
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed', '--booking-auth'], { env: process.env });
    await page.goto(booking);
    await page.evaluate(() => window.scrollTo(0, 180));
    const scroll = await page.evaluate(() => window.scrollY);
    await page.getByRole('link', { name: 'Iniciar sesión', exact: true }).click();
    await expect(frame(page).getByRole('heading', { name: 'Inicia sesión' })).toBeVisible();
    return scroll;
}

async function expectNaturalHeight(page) {
    await expect.poll(async () => page.locator('[data-booking-auth-frame]').evaluate((element) => {
        const card = element.contentDocument.querySelector('.bh-customer-auth-card');
        return Math.abs(element.getBoundingClientRect().height - card.getBoundingClientRect().height);
    })).toBeLessThan(3);
    expect(await page.locator('[data-booking-auth-frame]').evaluate((element) => {
        const root = element.contentDocument.documentElement;
        return root.scrollHeight <= root.clientHeight + 2;
    })).toBe(true);
}

test('compact shared shell fits content, locks background and restores scrolling', async ({ page }, testInfo) => {
    const originalScroll = await openLogin(page);
    const auth = frame(page);
    await expect(page.locator('[data-booking-auth-close]')).toHaveText('');
    await expect(page.locator('[data-booking-auth-close] svg')).toBeVisible();
    await expect(page.locator('body')).toHaveCSS('position', 'fixed');
    await expect(auth.locator('.bh-customer-auth-identity')).toHaveCSS('text-align', 'center');
    await expect(auth.locator('header')).toHaveCSS('text-align', 'center');
    await expectNaturalHeight(page);
    const loginHeight = await page.locator('[data-booking-auth-frame]').evaluate((node) => node.clientHeight);
    const email = auth.getByLabel('Correo electrónico', { exact: true });
    const password = auth.getByLabel('Contraseña', { exact: true });
    await expect(email).toHaveCSS('height', '44px');
    await expect(password).toHaveCSS('height', '44px');
    await expect(email).toHaveAttribute('autocomplete', 'username');
    await expect(password).toHaveAttribute('autocomplete', 'current-password');
    await password.fill('Visible-only-for-testing!42');
    await auth.getByRole('button', { name: 'Mostrar contraseña', exact: true }).click();
    await expect(password).toHaveAttribute('type', 'text');
    await auth.getByRole('button', { name: 'Ocultar contraseña', exact: true }).click();
    await expect(password).toHaveAttribute('type', 'password');
    await password.focus();
    const passwordFocus = await password.evaluate((node) => getComputedStyle(node).outlineColor);
    await email.focus();
    expect(await email.evaluate((node) => getComputedStyle(node).outlineColor)).toBe(passwordFocus);
    await page.screenshot({ path: `/tmp/booking-auth-compact-login-${testInfo.project.name}.png` });
    await auth.getByRole('link', { name: '¿La olvidaste?' }).click();
    await expect(auth.getByRole('heading', { name: 'Recupera tu contraseña' })).toBeVisible();
    await expect(auth.locator('header')).not.toContainText('Browser test shop');
    await expectNaturalHeight(page);
    expect(await page.locator('[data-booking-auth-frame]').evaluate((node) => node.clientHeight)).toBeLessThan(loginHeight);
    await auth.getByLabel('Correo electrónico', { exact: true }).press('Escape');
    await expect(page.locator('[data-booking-auth-dialog]')).not.toBeVisible();
    await expect(page.locator('body')).not.toHaveCSS('position', 'fixed');
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(originalScroll);
});

test('registration is compact, shows requirements once and scrolls only on short screens', async ({ page }, testInfo) => {
    await openLogin(page);
    const auth = frame(page);
    await auth.getByRole('link', { name: 'Crear cuenta', exact: true }).click();
    await expect(auth.getByRole('heading', { name: 'Crea tu cuenta', exact: true })).toBeVisible();
    await expectNaturalHeight(page);
    await expect(auth.locator('[data-password-requirement]')).toHaveCount(5);
    await expect(auth.locator('[data-password-requirements] > p')).toHaveCount(0);
    await expect(auth.locator('[data-password-confirmation-status]')).not.toBeVisible();
    await auth.locator('[name="password"]').fill('Browser-test-password!42');
    await expect(auth.locator('[data-password-requirement][data-met="true"]')).toHaveCount(5);
    await auth.locator('[name="password_confirmation"]').fill('different');
    await expect(auth.locator('[data-password-confirmation-status]')).toHaveText('Las contraseñas no coinciden.');
    await auth.locator('[name="password_confirmation"]').fill('Browser-test-password!42');
    await expect(auth.locator('[data-password-confirmation-status]')).toHaveText('Las contraseñas coinciden.');
    await auth.locator('[name="password_confirmation"]').fill('');
    await expect(auth.locator('[data-password-confirmation-status]')).not.toBeVisible();
    await auth.getByRole('button', { name: 'Mostrar contraseña', exact: true }).first().click();
    await expect(auth.locator('[name="password"]')).toHaveAttribute('type', 'text');
    await expect(auth.locator('[name="password_confirmation"]')).toHaveAttribute('type', 'password');
    await page.screenshot({ path: `/tmp/booking-auth-compact-register-${testInfo.project.name}.png` });
    await page.setViewportSize({ width: page.viewportSize().width, height: 400 });
    await expect.poll(() => page.locator('[data-booking-auth-frame]').evaluate((node) => node.clientHeight)).toBeLessThanOrEqual(368);
    await expect.poll(() => page.locator('[data-booking-auth-frame]').evaluate((node) => {
        const root = node.contentDocument.documentElement;
        return root.scrollHeight > root.clientHeight;
    })).toBe(true);
    await auth.locator('.bh-customer-auth-signature').scrollIntoViewIfNeeded();
    await expect(auth.locator('.bh-customer-auth-signature')).toBeInViewport();
    await expect(page.locator('[data-booking-auth-close]')).toBeInViewport();
    await page.getByRole('button', { name: 'Cerrar autenticación' }).click();
    await expect(page.locator('[data-booking-auth-dialog]')).not.toBeVisible();
    await expect(page.locator('body')).not.toHaveCSS('position', 'fixed');
});
