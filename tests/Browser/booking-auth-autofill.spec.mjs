import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

test('autofilled login inputs keep tenant surface and focus styling', async ({ page }) => {
    execFileSync('php', ['tests/Browser/weekly-server.php', '--seed', '--booking-auth'], { env: process.env });
    await page.goto('/barbershops/weekly-browser-test/book');
    await page.getByRole('link', { name: 'Iniciar sesión', exact: true }).click();
    const auth = page.frameLocator('[data-booking-auth-frame]');
    const email = auth.getByLabel('Correo electrónico', { exact: true });
    await expect(email).toBeVisible();
    const session = await page.context().newCDPSession(page);
    await session.send('DOM.enable');
    await session.send('CSS.enable');
    await session.send('DOM.getDocument', { depth: -1, pierce: true });
    for (const name of ['email', 'password']) {
        const field = auth.locator(`input[name="${name}"]`);
        const colors = await field.evaluate((node) => ({ text: getComputedStyle(node).color, surface: getComputedStyle(node).backgroundColor }));
        const { result } = await session.send('Runtime.evaluate', {
            expression: `document.querySelector('[data-booking-auth-frame]').contentDocument.querySelector('input[name="${name}"]')`,
        });
        const { nodeId } = await session.send('DOM.requestNode', { objectId: result.objectId });
        await session.send('CSS.forcePseudoState', { nodeId, forcedPseudoClasses: ['autofill'] });
        await field.focus();
        expect(await field.evaluate((node) => node.matches(':autofill'))).toBe(true);
        await expect(field).toHaveCSS('-webkit-text-fill-color', colors.text);
        await expect.poll(() => field.evaluate((node) => getComputedStyle(node).boxShadow)).toContain(colors.surface);
        await expect(field).toHaveCSS('outline-style', 'solid');
        await expect(field).toHaveCSS('outline-width', '2px');
        await session.send('CSS.forcePseudoState', { nodeId, forcedPseudoClasses: [] });
    }
    await session.detach();
});
