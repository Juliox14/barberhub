import test from 'node:test';
import assert from 'node:assert/strict';
import { createServiceCatalog } from '../../resources/js/services-filters.js';

const endpoint = 'https://barvel.test/barbershops/weekly-browser-test/services';
const selectors = ['[data-service-count]', '[data-service-results]', '[data-service-editors]'];
const response = (html = 'updated', options = {}) => ({
    ok: true, redirected: false, url: endpoint,
    headers: { get: () => 'text/html; charset=UTF-8' }, text: async () => html,
    ...options,
});

function harness(fetcher, { tenant = '7', missing = false } = {}) {
    const fields = Object.fromEntries(['search', 'category', 'status'].map(name => [name, { value: '' }]));
    const regions = Object.fromEntries(selectors.map(selector => [selector, {
        childNodes: ['original'], replaceChildren(...nodes) { this.childNodes = nodes; },
    }]));
    const root = { dataset: { tenant: '7' }, querySelector: selector => selector === 'form[role=search]' ? { elements: { namedItem: name => fields[name] } } : regions[selector] };
    const timers = new Map();
    let timerId = 0;
    const window = {
        location: new URL(endpoint), AbortController,
        setTimeout: (callback, delay) => { timers.set(++timerId, { callback, delay }); return timerId; },
        clearTimeout: id => timers.delete(id),
        history: { replaceState: (_state, _title, url) => { window.location = new URL(url); } },
        Alpine: { mutateDom: callback => callback(), destroyTree() {}, initTree() {} },
    };
    const catalog = createServiceCatalog({ root, window, document: { importNode: node => node }, fetcher,
        parseHTML: html => ({ querySelectorAll: () => [{ dataset: { tenant }, querySelectorAll: selector => missing && selector === selectors[2] ? [] : [{ childNodes: [html] }] }] }),
    });
    return { catalog, regions, fields, window, timers };
}

test('filters use the existing same-origin GET, replace scoped regions and synchronize URL', async () => {
    const calls = [];
    const app = harness(async (...args) => { calls.push(args); return response(); });
    app.fields.search.value = ' corte ';
    app.fields.category.value = '4';
    app.fields.status.value = 'active';
    assert.equal(await app.catalog.refresh(), true);
    const [url, options] = calls[0];
    assert.equal(new URL(url).searchParams.get('search'), 'corte');
    assert.equal(new URL(url).searchParams.get('category'), '4');
    assert.equal(new URL(url).searchParams.get('status'), 'active');
    assert.equal(options.credentials, 'same-origin');
    assert.equal(options.method, 'GET');
    for (const region of Object.values(app.regions)) assert.deepEqual(region.childNodes, ['updated']);
    assert.equal(app.window.location.href, url);
    assert.equal(app.catalog.loading, false);
});

test('typing is debounced and invalidates an earlier response before the debounce finishes', async () => {
    const pending = [];
    const app = harness((_url, options) => new Promise(resolve => pending.push({ resolve, options })));
    const first = app.catalog.refresh();
    app.fields.search.value = 'nuevo';
    app.catalog.schedule();
    app.catalog.schedule();
    assert.equal(app.timers.size, 1);
    assert.equal([...app.timers.values()][0].delay, 300);
    assert.equal(pending[0].options.signal.aborted, true);
    pending[0].resolve(response('stale'));
    assert.equal(await first, false);
    assert.deepEqual(app.regions[selectors[1]].childNodes, ['original']);
    const latest = [...app.timers.values()][0].callback();
    pending[1].resolve(response('latest'));
    assert.equal(await latest, true);
    assert.deepEqual(app.regions[selectors[1]].childNodes, ['latest']);
});

test('latest selection wins even when an aborted request resolves last', async () => {
    const pending = [];
    const app = harness((_url, options) => new Promise(resolve => pending.push({ resolve, options })));
    const first = app.catalog.refresh();
    app.fields.status.value = 'inactive';
    const second = app.catalog.refresh();
    pending[1].resolve(response('latest'));
    assert.equal(await second, true);
    pending[0].resolve(response('stale'));
    assert.equal(await first, false);
    assert.deepEqual(app.regions[selectors[1]].childNodes, ['latest']);
    assert.equal(app.window.location.searchParams.get('status'), 'inactive');
    assert.equal(app.catalog.error, '');
    assert.equal(app.catalog.loading, false);
});

test('failed, redirected, foreign and malformed responses retain previous content and URL', async () => {
    for (const [result, settings] of [
        [response('failure', { ok: false }), {}],
        [response('login', { redirected: true }), {}],
        [response('json', { headers: { get: () => 'application/json' } }), {}],
        [response('foreign', { url: 'https://other.test/services' }), {}],
        [response('foreign'), { tenant: '8' }],
        [response('incomplete'), { missing: true }],
    ]) {
        const app = harness(async () => result, settings);
        app.fields.search.value = 'corte';
        assert.equal(await app.catalog.refresh(), false);
        for (const region of Object.values(app.regions)) assert.deepEqual(region.childNodes, ['original']);
        assert.equal(app.window.location.href, endpoint);
        assert.match(app.catalog.error, /No se pudo actualizar.*resultados anteriores/);
        assert.equal(app.catalog.loading, false);
    }
});

test('clear resets filters without losing sort, and retry can recover after a network failure', async () => {
    let fail = true;
    const app = harness(async () => { if (fail) throw new Error('offline'); return response(); });
    app.window.location = new URL(endpoint + '?sort=price&direction=desc&search=corte');
    app.fields.search.value = 'corte';
    app.fields.category.value = '4';
    app.fields.status.value = 'inactive';
    assert.equal(await app.catalog.refresh(), false);
    fail = false;
    assert.equal(await app.catalog.clearFilters(), true);
    for (const field of Object.values(app.fields)) assert.equal(field.value, '');
    assert.equal(app.catalog.hasFilters, false);
    assert.equal(app.window.location.search, '?sort=price&direction=desc');
    assert.equal(app.catalog.error, '');
});

test('destroy aborts pending work and prevents late content changes', async () => {
    let finish;
    let signal;
    const app = harness((_url, options) => { signal = options.signal; return new Promise(resolve => { finish = resolve; }); });
    const request = app.catalog.refresh();
    app.catalog.destroy();
    assert.equal(signal.aborted, true);
    finish(response('late'));
    assert.equal(await request, false);
    assert.deepEqual(app.regions[selectors[1]].childNodes, ['original']);
});


test('sorting refreshes asynchronously with current criteria and preserves modified link clicks', async () => {
    const calls = [];
    const app = harness(async url => { calls.push(url); return response(); });
    app.fields.search.value = 'corte';
    const link = { href: endpoint + '?sort=price&direction=desc' };
    let prevented = 0;
    const event = { target: { closest: () => link }, button: 0, preventDefault: () => prevented++ };
    assert.equal(await app.catalog.followSort(event), true);
    assert.equal(prevented, 1);
    assert.equal(new URL(calls[0]).searchParams.get('sort'), 'price');
    assert.equal(new URL(calls[0]).searchParams.get('direction'), 'desc');
    assert.equal(new URL(calls[0]).searchParams.get('search'), 'corte');
    app.catalog.followSort({ ...event, ctrlKey: true });
    assert.equal(prevented, 1);
    assert.equal(calls.length, 1);
});
