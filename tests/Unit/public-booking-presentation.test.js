import test from 'node:test';
import assert from 'node:assert/strict';
import { initializePublicBooking, formatBookingPrice } from '../../resources/js/public-booking.js';

function element(properties = {}) {
    return {
        children: [], listeners: {}, dataset: {}, value: '', hidden: false, disabled: false, textContent: '',
        append(...children) { this.children.push(...children); },
        replaceChildren(...children) { this.children = children; },
        setAttribute(name, value) { this[name] = value; },
        addEventListener(name, listener) { this.listeners[name] = listener; },
        querySelector() { return null; },
        querySelectorAll() { return []; },
        ...properties,
    };
}

function createBookingDocument() {
    const barber = element({ value: '1', name: 'barber_id', type: 'radio' });
    const date = element({ value: '2026-10-05', min: '2026-10-05', max: '2026-10-10' });
    const list = element();
    const serviceFieldset = element();
    const serviceStatus = element();
    const serviceLoading = element();
    const selectedService = element({ value: '9', dataset: { serviceName: 'Corte', servicePrice: '0.00', serviceDuration: '30' } });
    const slotList = element();
    const form = element({
        dataset: { emailVerified: 'false', availabilityReady: 'false' },
        querySelector(selector) {
            return ({ '[name="service_id"]': element(), '[data-slot-submit]': element() })[selector] ?? null;
        },
    });
    const filters = element({
        dataset: { bookingUrl: '/booking', availabilityUrl: '/availability' },
        reportValidity: () => true,
        querySelector(selector) {
            return ({
                '[name="barber_id"]': barber,
                '[name="barber_id"]:checked': barber,
                '[name="date"]': date,
                '[data-service-list]': list,
                '[data-service-fieldset]': serviceFieldset,
                '[data-service-status]': serviceStatus,
                '[data-service-loading]': serviceLoading,
                '[data-step-panel="2"]': element(),
                '[data-step-panel="3"]': element(),
                '[data-date-options]': null,
                '[data-date-picker]': null,
                '[data-calendar-grid]': null,
                '[data-calendar-status]': null,
                '[data-slot-fieldset]': element(),
                '[name="service_id"]:checked': selectedService,
            })[selector] ?? null;
        },
    });
    const nodes = {
        '[data-availability]': filters,
        '[data-public-booking]': form,
        '[data-slot-list]': slotList,
        '[data-slot-status]': element(),
        '[data-selected-slot]': element(),
    };
    const document = {
        listeners: {},
        addEventListener(name, listener) { this.listeners[name] = listener; },
        dispatchEvent(event) { this.listeners[event.type]?.(event); },
        querySelector: (selector) => nodes[selector] ?? null,
        querySelectorAll: (selector) => nodes[selector] ? [nodes[selector]] : [],
        createElement: (tagName) => element({ tagName }),
    };

    return { document, filters, barber, date, list, slotList, serviceFieldset, serviceStatus, serviceLoading };
}

test('public prices add a peso prefix without changing missing or zero values', () => {
    assert.equal(formatBookingPrice('235.00'), '$235.00');
    assert.equal(formatBookingPrice('0.00'), '$0.00');
    assert.equal(formatBookingPrice(0), '$0');
    assert.equal(formatBookingPrice('—'), '—');
    assert.equal(formatBookingPrice(undefined), '—');
});

test('service fetch shows an accessible skeleton and clears it on success and error', async () => {
    const fixture = createBookingDocument();
    const responses = [];
    initializePublicBooking(fixture.document, (url, options) => new Promise((resolve) => responses.push({ url, options, resolve })));

    const firstFetch = fixture.barber.listeners.change();
    assert.equal(fixture.list.getAttribute?.('aria-busy') ?? fixture.list['aria-busy'], 'true');
    assert.equal(fixture.serviceLoading.hidden, false);
    assert.equal(fixture.serviceLoading.textContent, 'Cargando servicios disponibles…');
    assert.equal(fixture.list.children.filter((child) => child.className === 'bh-public-service-skeleton').length, 3);
    assert.equal(fixture.serviceFieldset.disabled, true);
    responses[0].resolve({ ok: true, json: async () => ({ services: [{ id: 1, name: 'Corte', price: '0.00', duration_minutes: 30 }] }) });
    await firstFetch;

    assert.equal(fixture.list.children.some((child) => child.className === 'bh-public-service-skeleton'), false);
    assert.equal(fixture.serviceLoading.hidden, true);
    assert.equal(fixture.list.children.at(-1).children.at(-1).textContent, '$0.00');
    assert.equal(fixture.list.children.at(-1).children[0].dataset.servicePrice, '0.00');

    const failedFetch = fixture.barber.listeners.change();
    responses[1].resolve({ ok: false, json: async () => ({}) });
    await failedFetch;
    assert.equal(fixture.list.children.length, 0);
    assert.equal(fixture.serviceStatus.textContent, 'No pudimos consultar los servicios. Intenta nuevamente.');
    assert.equal(fixture.serviceLoading.hidden, true);
});

test('async slot prices display pesos while preserving their API dataset value', async () => {
    const fixture = createBookingDocument();
    initializePublicBooking(fixture.document, async () => ({
        ok: true,
        json: async () => ({ slots: [{ starts_at: '2026-10-05T10:00', barber_id: 7, barber_name: 'María', price: '0.00' }] }),
    }));
    await fixture.filters.listeners.change({ target: { name: 'service_id' } });

    const slotPrice = fixture.slotList.children[0].children[1].children[2];
    assert.equal(slotPrice.textContent, '$0.00');
    assert.equal(fixture.slotList.children[0].children[0].dataset.price, '0.00');
});

test('switching barbers aborts stale service loading and an empty response clears the skeleton', async () => {
    const fixture = createBookingDocument();
    const responses = [];
    initializePublicBooking(fixture.document, (url, options) => new Promise((resolve) => responses.push({ options, resolve })));

    const oldFetch = fixture.barber.listeners.change();
    fixture.barber.value = '2';
    const currentFetch = fixture.barber.listeners.change();
    assert.equal(responses[0].options.signal.aborted, true);
    responses[0].resolve({ ok: true, json: async () => ({ services: [{ id: 9, name: 'Stale', price: '99.00', duration_minutes: 30 }] }) });
    await oldFetch;
    assert.equal(fixture.list.children.filter((child) => child.className === 'bh-public-service-skeleton').length, 3);
    assert.equal(fixture.serviceLoading.hidden, false);

    responses[1].resolve({ ok: true, json: async () => ({ services: [] }) });
    await currentFetch;
    assert.equal(fixture.list.children.length, 0);
    assert.equal(fixture.list['aria-busy'], 'false');
    assert.equal(fixture.serviceLoading.hidden, true);
    assert.equal(fixture.serviceStatus.hidden, false);
    assert.equal(fixture.serviceStatus.textContent, 'Este profesional aún no tiene servicios asignados.');
});
