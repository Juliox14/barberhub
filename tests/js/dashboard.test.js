import test from 'node:test';
import assert from 'node:assert/strict';
import { createDashboardRefresh } from '../../resources/js/dashboard.js';

function harness(fetcher, { tenant = 'weekly-browser-test', mode = 'personal', parseHTML } = {}) {
    const current = {
        dataset: { tenant, mode },
        childNodes: ['server-rendered dashboard'],
        replaceChildren(...nodes) { this.childNodes = nodes; },
    };
    const wrapper = {
        busy: 'false',
        querySelector(selector) { return selector === '[data-dashboard-content]' ? current : null; },
        setAttribute(name, value) { if (name === 'aria-busy') this.busy = value; },
    };
    const imported = [];
    const document = { importNode(node) { imported.push(node); return node; } };
    const window = {
        location: new URL('https://barvel.test/barbershops/weekly-browser-test/dashboard?view=personal'),
        DOMParser: class {},
        Alpine: { destroyTree() {}, initTree() {} },
    };
    const refresh = createDashboardRefresh({ root: wrapper, document, window, fetcher, parseHTML });

    return { refresh, current, wrapper, imported, window };
}

function htmlResponse(html, { url = 'https://barvel.test/barbershops/weekly-browser-test/dashboard?view=personal', status = 200, redirected = false } = {}) {
    return {
        ok: status >= 200 && status < 300,
        status,
        redirected,
        url,
        headers: { get: name => name.toLowerCase() === 'content-type' ? 'text/html; charset=UTF-8' : null },
        text: async () => html,
    };
}

function parsedRegion({ tenant = 'weekly-browser-test', mode = 'personal', content = 'updated dashboard' } = {}) {
    return {
        dataset: { tenant, mode },
        childNodes: [content],
    };
}

test('refresh requests the current URL with same-origin credentials and replaces only the matching dashboard region', async () => {
    const calls = [];
    const incoming = parsedRegion();
    const app = harness(async (...args) => {
        calls.push(args);
        return htmlResponse('valid page');
    }, { parseHTML: () => ({ querySelectorAll: () => [incoming] }) });

    assert.equal(await app.refresh.refresh(), true);
    assert.equal(calls[0][0], app.window.location.href);
    assert.equal(calls[0][1].method, 'GET');
    assert.equal(calls[0][1].credentials, 'same-origin');
    assert.equal(calls[0][1].headers.Accept, 'text/html');
    assert.equal(app.current.childNodes[0], 'updated dashboard');
    assert.equal(app.wrapper.busy, 'false');
    assert.equal(app.refresh.status, 'Dashboard actualizado.');
});

test('failed, redirected, and non-HTML responses preserve rendered content and expose a retry message', async () => {
    for (const response of [
        htmlResponse('error page', { status: 503 }),
        htmlResponse('<form>login</form>', { redirected: true, url: 'https://barvel.test/login' }),
        { ...htmlResponse('<main>login</main>'), headers: { get: () => 'application/json' } },
        htmlResponse('foreign response', { url: 'https://other.test/barbershops/weekly-browser-test/dashboard?view=personal' }),
    ]) {
        const app = harness(async () => response, { parseHTML: () => ({ querySelectorAll: () => [] }) });
        assert.equal(await app.refresh.refresh(), false);
        assert.deepEqual(app.current.childNodes, ['server-rendered dashboard']);
        assert.match(app.refresh.status, /No se pudo actualizar.*conserva.*Reintenta/);
        assert.equal(app.wrapper.busy, 'false');
    }
});

test('foreign tenant or dashboard scope is rejected without replacing current content', async () => {
    for (const incoming of [
        parsedRegion({ tenant: 'another-shop' }),
        parsedRegion({ mode: 'business' }),
        parsedRegion(),
    ]) {
        const roots = incoming.dataset.mode === 'personal' && incoming.dataset.tenant === 'weekly-browser-test' ? [incoming, incoming] : [incoming];
        const app = harness(async () => htmlResponse('response'), { parseHTML: () => ({ querySelectorAll: () => roots }) });
        assert.equal(await app.refresh.refresh(), false);
        assert.deepEqual(app.current.childNodes, ['server-rendered dashboard']);
        assert.match(app.refresh.status, /No se pudo actualizar/);
    }
});

test('only one refresh runs at a time and reactive component state exposes loading and status', async () => {
    let resolveResponse;
    const app = harness(() => new Promise(resolve => { resolveResponse = resolve; }), {
        parseHTML: () => ({ querySelectorAll: () => [parsedRegion()] }),
    });
    const reactiveWrites = [];
    const reactiveState = new Proxy(app.refresh, {
        set(target, key, value) {
            reactiveWrites.push([key, value]);
            return Reflect.set(target, key, value);
        },
    });

    const first = reactiveState.refresh.call(reactiveState);
    assert.equal(app.wrapper.busy, 'true');
    assert.ok(reactiveWrites.some(([key, value]) => key === 'loading' && value === true));
    assert.equal(await reactiveState.refresh.call(reactiveState), false);
    resolveResponse(htmlResponse('valid page'));
    assert.equal(await first, true);
    assert.ok(reactiveWrites.some(([key, value]) => key === 'status' && value === 'Dashboard actualizado.'));
    assert.ok(reactiveWrites.some(([key, value]) => key === 'loading' && value === false));
    assert.equal(app.wrapper.busy, 'false');
});
