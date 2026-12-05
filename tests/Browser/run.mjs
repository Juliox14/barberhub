import { mkdtempSync, mkdirSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { spawn, spawnSync } from 'node:child_process';

const state = mkdtempSync(join(tmpdir(), 'barvel-weekly-browser-'));
mkdirSync(join(state, 'views'));
writeFileSync(join(state, 'browser-test-state'), 'isolated');
writeFileSync(join(state, 'database.sqlite'), '');
const env = {
    ...process.env,
    BARVEL_BROWSER_STATE_DIR: state,
    APP_ENV: 'testing', APP_DEBUG: 'true', APP_URL: 'http://127.0.0.1:8876',
    DB_CONNECTION: 'sqlite', DB_DATABASE: join(state, 'database.sqlite'), DB_URL: '',
    SESSION_DRIVER: 'database', CACHE_STORE: process.env.BARVEL_BROWSER_AUTH_MODALS === '1' ? 'file' : 'array', QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'array', RECAPTCHA_ENABLED: 'false',
};
let server;
try {
    const seed = spawnSync('php', ['tests/Browser/weekly-server.php', '--seed'], { env, stdio: 'inherit' });
    if (seed.status !== 0) process.exitCode = seed.status ?? 1;
    else {
        if (env.BARVEL_BROWSER_AUTH_MODALS === '1') {
            server = spawn('php', ['-S', '127.0.0.1:8876', '-t', 'public', 'tests/Browser/weekly-server.php'], { env, stdio: 'ignore' });
            const ready = spawnSync('curl', ['--retry', '5', '--retry-connrefused', '--retry-delay', '1', '--max-time', '5', '--fail', '--silent', 'http://127.0.0.1:8876/login'], { stdio: 'ignore' });
            if (ready.status !== 0) throw new Error('The isolated browser server did not become ready.');
            env.BARVEL_BROWSER_EXTERNAL_SERVER = '1';
        }
        const result = spawnSync(process.execPath, ['node_modules/@playwright/test/cli.js', 'test', ...process.argv.slice(2)], { env, stdio: 'inherit' });
        process.exitCode = result.status ?? 1;
    }
} finally {
    server?.kill('SIGTERM');
    rmSync(state, { recursive: true, force: true });
}
