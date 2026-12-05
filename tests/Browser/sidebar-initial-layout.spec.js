import { readFileSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { test, expect } from '@playwright/test';

const projectRoot = process.cwd();
const manifest = JSON.parse(readFileSync(join(projectRoot, 'public/build/manifest.json'), 'utf8'));
const appStyles = readFileSync(join(projectRoot, 'public/build', manifest['resources/css/app.css'].file), 'utf8');
const alpineRuntime = resolve(projectRoot, 'node_modules/alpinejs/dist/cdn.min.js');
const layoutPaths = [
    'resources/views/components/tenant-layout.blade.php',
    'resources/views/components/platform-layout.blade.php',
];

function extractSidebarMarkup(layoutPath) {
    const source = readFileSync(join(projectRoot, layoutPath), 'utf8');
    const rootLine = source.split('\n').find(line => line.includes('class="min-h-screen lg:grid'));
    const rootStart = source.indexOf(rootLine);
    const asideStart = source.indexOf('<aside', rootStart);
    const asideEnd = source.indexOf('>', asideStart) + 1;

    if (!rootLine || asideStart < 0 || asideEnd <= asideStart) {
        throw new Error(`Could not extract sidebar markup from ${layoutPath}`);
    }

    return {
        root: rootLine.replace(/x-data=.*? :class=/, 'x-data="{ menuOpen: false, sidebarCollapsed: false }" :class='),
        aside: source.slice(asideStart, asideEnd),
    };
}

async function renderSidebar(page, layoutPath, viewport) {
    const { root, aside } = extractSidebarMarkup(layoutPath);
    await page.setViewportSize(viewport);
    await page.setContent(`<style>${appStyles}</style><body class="bh-app">${root}${aside}<div class="min-w-0"></div></div></body>`);

    return page.locator('aside.bh-sidebar');
}

for (const layoutPath of layoutPaths) {
    test(`${layoutPath} preserves sidebar geometry before and after Alpine initializes`, async ({ page }) => {
        const sidebar = await renderSidebar(page, layoutPath, { width: 1280, height: 900 });

        await expect.poll(() => sidebar.evaluate(element => ({
            width: element.getBoundingClientRect().width,
            position: getComputedStyle(element).position,
        }))).toEqual({ width: 250, position: 'sticky' });

        await page.addScriptTag({ path: alpineRuntime });
        await expect.poll(() => page.evaluate(() => Boolean(document.querySelector('[x-data]')?._x_dataStack))).toBe(true);
        await expect.poll(() => sidebar.evaluate(element => element.getBoundingClientRect().width)).toBe(250);

        await page.evaluate(() => {
            Alpine.$data(document.querySelector('[x-data]')).sidebarCollapsed = true;
        });
        await expect.poll(() => sidebar.evaluate(element => element.getBoundingClientRect().width)).toBeGreaterThan(87);
        await expect.poll(() => sidebar.evaluate(element => element.getBoundingClientRect().width)).toBeLessThan(89);

        await page.evaluate(() => {
            Alpine.$data(document.querySelector('[x-data]')).sidebarCollapsed = false;
        });
        await expect.poll(() => sidebar.evaluate(element => element.getBoundingClientRect().width)).toBe(250);

        await page.setViewportSize({ width: 768, height: 900 });
        await page.evaluate(() => {
            Alpine.$data(document.querySelector('[x-data]')).menuOpen = false;
        });
        await expect.poll(() => sidebar.evaluate(element => element.getBoundingClientRect().left)).toBeLessThan(-280);
        await expect.poll(() => sidebar.evaluate(element => ({
            width: element.getBoundingClientRect().width,
            position: getComputedStyle(element).position,
        }))).toEqual({ width: 288, position: 'fixed' });

        await page.evaluate(() => {
            Alpine.$data(document.querySelector('[x-data]')).menuOpen = true;
        });
        await expect.poll(() => sidebar.evaluate(element => element.getBoundingClientRect().left)).toBe(0);
        await expect.poll(() => sidebar.evaluate(element => element.getBoundingClientRect().width)).toBe(288);
    });
}
