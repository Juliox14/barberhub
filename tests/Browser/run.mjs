import { mkdtempSync, mkdirSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { spawnSync } from 'node:child_process';

const state = mkdtempSync(join(tmpdir(), 'barvel-weekly-browser-'));
mkdirSync(join(state, 'views'));
writeFileSync(join(state, 'browser-test-state'), 'isolated');
writeFileSync(join(state, 'database.sqlite'), '');
const env = {
    ...process.env,
    BARVEL_BROWSER_STATE_DIR: state,
    APP_ENV: 'testing', APP_DEBUG: 'true', APP_URL: 'http://127.0.0.1:8876',
    DB_CONNECTION: 'sqlite', DB_DATABASE: join(state, 'database.sqlite'), DB_URL: '',
    SESSION_DRIVER: 'database', CACHE_STORE: 'array', QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'array', RECAPTCHA_ENABLED: 'false',
};
try {
    const seed = spawnSync('php', ['tests/Browser/weekly-server.php', '--seed'], { env, stdio: 'inherit' });
    if (seed.status !== 0) process.exitCode = seed.status ?? 1;
    else {
        const result = spawnSync(process.execPath, ['node_modules/@playwright/test/cli.js', 'test', ...process.argv.slice(2)], { env, stdio: 'inherit' });
        process.exitCode = result.status ?? 1;
    }
} finally {
    rmSync(state, { recursive: true, force: true });
}
