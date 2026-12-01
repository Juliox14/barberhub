import test from 'node:test';
import assert from 'node:assert/strict';
import { addDays, minuteLabel, slotAvailable, blockGeometry, layoutBlocks, createAgenda } from '../../resources/js/agenda.js';

test('temporal navigation preserves calendar dates across month and year boundaries', () => {
    assert.equal(addDays('2026-12-31', 1), '2027-01-01');
    assert.equal(addDays('2026-03-02', -7), '2026-02-23');
    assert.equal(minuteLabel(555), '09:15');
});

test('real duration controls appointment placement and height', () => {
    assert.deepEqual(blockGeometry({ start: 555, end: 600 }, 540), { top: 22.5, height: 67.5 });
});

test('available slots respect effective windows and unfiltered occupied appointments', () => {
    const day = { date: '2026-10-05', windows: [{ barber_id: 1, start: 540, end: 1020 }] };
    const busy = [{ id: 5, barber_id: 1, date: day.date, start: 600, end: 645 }];
    assert.equal(slotAvailable(day, 1, 585, busy), true);
    assert.equal(slotAvailable(day, 1, 600, busy), false);
    assert.equal(slotAvailable(day, 1, 630, busy), false);
    assert.equal(slotAvailable(day, 1, 645, busy), true);
    assert.equal(slotAvailable(day, 1, 525, busy), false);
    assert.equal(slotAvailable(day, 2, 600, busy), false);
    assert.equal(slotAvailable(day, 1, 600, busy, 5), true);
    assert.equal(slotAvailable(day, 1, 1020, busy), false);
});

test('overlapping appointment states remain visible in separate calendar lanes', () => {
    const layout = layoutBlocks([{ id: 1, start: 540, end: 600 }, { id: 2, start: 555, end: 585 }, { id: 3, start: 600, end: 630 }]);
    assert.deepEqual(layout[1], { lane: 0, lanes: 2 });
    assert.deepEqual(layout[2], { lane: 1, lanes: 2 });
    assert.deepEqual(layout[3], { lane: 0, lanes: 1 });
});

test('failed mutation leaves the original appointment and displays the backend conflict', async () => {
    const initial = { date: '2026-10-05', view: 'day', filters: {}, appointments: [{ id: 5, start: 600, end: 645 }] };
    const agenda = createAgenda(initial, '/agenda');
    const originalFetch = globalThis.fetch;
    globalThis.fetch = async () => ({ ok: false, status: 422, json: async () => ({ errors: { starts_at: ['El barbero ya tiene una cita activa en ese horario.'] } }) });
    try {
        assert.equal(await agenda.mutate('/reschedule', new FormData(), 'PUT'), false);
        assert.deepEqual(agenda.data.appointments, initial.appointments);
        assert.equal(agenda.error, 'El barbero ya tiene una cita activa en ese horario.');
        assert.equal(agenda.saving, false);
    } finally { globalThis.fetch = originalFetch; }
});

test('an expired session returning HTML is not reported as a successful mutation', async () => {
    const agenda = createAgenda({ filters: {}, appointments: [{ id: 9 }] }, '/agenda');
    const originalFetch = globalThis.fetch;
    globalThis.fetch = async () => ({ ok: true, json: async () => { throw new SyntaxError('HTML login page'); } });
    try {
        assert.equal(await agenda.mutate('/cancel', new FormData()), false);
        assert.equal(agenda.notice, '');
        assert.match(agenda.error, /sesión/);
        assert.equal(agenda.data.appointments[0].id, 9);
    } finally { globalThis.fetch = originalFetch; }
});

test('data refresh preserves selected appointment, filters and scroll container', async () => {
    const agenda = createAgenda({ date: '2026-10-05', view: 'day', filters: { barber_id: 3, service_id: '', status: '' }, appointments: [{ id: 9 }] }, '/agenda');
    agenda.selectedId = 9;
    agenda.$refs = { calendar: { scrollTop: 444 } };
    const originalFetch = globalThis.fetch;
    const originalWindow = globalThis.window;
    let requestedUrl;
    let replacedUrl;
    globalThis.window = { location: { origin: 'https://barvel.test' }, history: { replaceState: (_state, _title, url) => { replacedUrl = String(url); } } };
    globalThis.fetch = async url => {
        requestedUrl = String(url);
        return { ok: true, json: async () => ({ ...agenda.data, appointments: [{ id: 9, status: 'completed' }] }) };
    };
    try {
        assert.equal(await agenda.load(), true);
        assert.match(requestedUrl, /barber_id=3/);
        assert.match(replacedUrl, /view=day/);
        assert.equal(agenda.selected.status, 'completed');
        assert.equal(agenda.filters.barber_id, 3);
        assert.equal(agenda.$refs.calendar.scrollTop, 444);
        assert.equal(agenda.loading, false);
    } finally { globalThis.fetch = originalFetch; globalThis.window = originalWindow; }
});

test('connection failure preserves appointments and actionable feedback', async () => {
    const agenda = createAgenda({ filters: {}, appointments: [{ id: 9 }] }, '/agenda');
    const originalFetch = globalThis.fetch;
    globalThis.fetch = async () => { throw new TypeError('network down'); };
    try {
        assert.equal(await agenda.mutate('/cancel', new FormData()), false);
        assert.equal(agenda.data.appointments[0].id, 9);
        assert.match(agenda.error, /conexión/);
    } finally { globalThis.fetch = originalFetch; }
});
