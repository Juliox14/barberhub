import { defineConfig, devices } from '@playwright/test';

if (!process.env.BARVEL_BROWSER_STATE_DIR) throw new Error('Use npm run test:browser to isolate browser test data.');

export default defineConfig({
    testDir: './tests/Browser',
    outputDir: './test-results',
    workers: 1,
    retries: 0,
    timeout: 30_000,
    globalTimeout: 120_000,
    reporter: 'list',
    use: {
        baseURL: 'http://127.0.0.1:8876',
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
    },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 1000 } } },
        { name: 'mobile', use: { ...devices['Pixel 7'] } },
    ],
    webServer: process.env.BARVEL_BROWSER_AUTH_MODALS === '1' && process.env.BARVEL_BROWSER_EXTERNAL_SERVER === '1' ? undefined : {
        command: 'php -S 127.0.0.1:8876 -t public tests/Browser/weekly-server.php',
        url: 'http://127.0.0.1:8876/login',
        reuseExistingServer: false,
        timeout: 30_000,
    },
});
