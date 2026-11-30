import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';
import vm from 'node:vm';

const pwaSource = (await readFile(new URL('../../resources/js/pwa.js', import.meta.url), 'utf8'))
    .replace("import('./customer-reminders.js');", '');
const customerRemindersSource = await readFile(new URL('../../resources/js/customer-reminders.js', import.meta.url), 'utf8');
const manifest = JSON.parse(await readFile(new URL('../../public/manifest.webmanifest', import.meta.url), 'utf8'));
const offlinePage = await readFile(new URL('../../public/offline.html', import.meta.url), 'utf8');
const serviceWorkerSource = await readFile(new URL('../../public/service-worker.js', import.meta.url), 'utf8');

function createElement() {
    return {
        classList: { add() {}, remove() {}, toggle() {} },
        addEventListener() {},
        dataset: {},
        textContent: '',
    };
}

function createCustomerRemindersBrowser(appName, hasDocumentElement = true) {
    const root = {
        dataset: {},
        querySelector: () => createElement(),
    };
    const status = createElement();
    root.querySelector = (selector) => selector === '[data-reminder-status]' ? status : createElement();
    const navigator = { userAgent: 'iPhone', maxTouchPoints: 0, standalone: false, serviceWorker: {} };
    const window = {
        matchMedia: () => ({ matches: false }),
        isSecureContext: true,
        PushManager: {},
        Notification: {},
        navigator,
    };
    const document = {
        documentElement: hasDocumentElement ? { dataset: appName === undefined ? {} : { appName } } : undefined,
        querySelector: () => root,
    };

    vm.runInNewContext(customerRemindersSource, { document, navigator, window, atob: () => '' });

    return status.textContent;
}

function createPwaBrowser(appName, hasDocumentElement = true) {
    const selectors = new Map([
        ['[data-pwa-controls]', { dataset: { accountId: 'account-1', pushSubscribed: 'false' } }],
        ['[data-pwa-install-alert]', createElement()],
        ['[data-push-alert]', createElement()],
        ['[data-pwa-install]', createElement()],
        ['[data-pwa-dismiss="install"]', createElement()],
        ['[data-pwa-dismiss="push"]', createElement()],
        ['[data-ios-install]', createElement()],
        ['[data-pwa-unavailable]', createElement()],
        ['[data-pwa-offline]', createElement()],
        ['[data-push-controls]', createElement()],
        ['[data-push-enable]', createElement()],
        ['[data-push-status]', createElement()],
        ['[data-ios-push-install]', createElement()],
    ]);
    const navigator = {
        userAgent: 'iPhone',
        maxTouchPoints: 0,
        standalone: false,
        onLine: true,
        serviceWorker: { register: () => Promise.resolve({}) },
    };
    const window = {
        navigator,
        isSecureContext: true,
        matchMedia: () => ({ matches: false }),
        sessionStorage: { getItem: () => null, setItem() {} },
        addEventListener() {},
        atob: () => '',
        PushManager: {},
        Notification: {},
    };
    const document = {
        documentElement: hasDocumentElement ? { dataset: appName === undefined ? {} : { appName } } : undefined,
        querySelector: (selector) => selectors.get(selector) ?? null,
    };

    vm.runInNewContext(pwaSource, { document, navigator, window, Promise, Uint8Array });

    return selectors.get('[data-push-status]').textContent;
}

test('customer reminder messages use the configured application brand and a safe fallback', () => {
    assert.equal(
        createCustomerRemindersBrowser('Mi marca'),
        'En iPhone o iPad, instala Mi marca en la pantalla de inicio para activar notificaciones.',
    );
    assert.equal(
        createCustomerRemindersBrowser(undefined),
        'En iPhone o iPad, instala Barvel en la pantalla de inicio para activar notificaciones.',
    );
});

test('PWA status messages use the configured application brand through text content', () => {
    assert.equal(
        createPwaBrowser('Mi marca'),
        'Instala Mi marca en la pantalla de inicio para activar notificaciones en iPhone o iPad.',
    );
    assert.equal(
        createPwaBrowser(undefined),
        'Instala Barvel en la pantalla de inicio para activar notificaciones en iPhone o iPad.',
    );
});

test('brand messages fall back safely when the document root is unavailable', () => {
    assert.equal(
        createCustomerRemindersBrowser(undefined, false),
        'En iPhone o iPad, instala Barvel en la pantalla de inicio para activar notificaciones.'
    );
    assert.equal(
        createPwaBrowser(undefined, false),
        'Instala Barvel en la pantalla de inicio para activar notificaciones en iPhone o iPad.'
    );
});

test('static PWA presentation is branded without changing its install identity or icon paths', async () => {
    assert.equal(manifest.name, 'Barvel');
    assert.equal(manifest.short_name, 'Barvel');
    assert.equal(manifest.id, '/');
    assert.equal(manifest.scope, '/');
    assert.equal(manifest.start_url, '/dashboard');
    assert.match(serviceWorkerSource, /const CACHE_NAME = 'barberhub-shell-v1';/);
    assert.deepEqual(manifest.icons.map(({ src }) => src), [
        '/icons/barberhub-192.png',
        '/icons/barberhub-512.png',
    ]);
    for (const size of [180, 192, 512]) {
        const icon = await readFile(new URL(`../../public/icons/barberhub-${size}.png`, import.meta.url));
        assert.equal(icon.subarray(0, 8).toString('hex'), '89504e470d0a1a0a');
        assert.equal(icon.readUInt32BE(16), size);
        assert.equal(icon.readUInt32BE(20), size);
    }
    assert.match(offlinePage, /Barvel/);
    assert.doesNotMatch(offlinePage, /BarberHub/);
});
