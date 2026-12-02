import test from 'node:test';
import assert from 'node:assert/strict';
import { createWeeklyAvailability } from '../../resources/js/weekly-availability.js';

const initial = () => ({ version: 'v1', days: [
    { weekday: 1, label: 'Lunes', opens_at: '09:00', closes_at: '18:00' },
    { weekday: 2, label: 'Martes', opens_at: '10:00', closes_at: '16:00' },
], barbers: [1, 2].map(id => ({ id, name: `Barber ${id}`, days: [1, 2].map(weekday => ({ barber_id: id, weekday, status: 'pending', starts_at: '', ends_at: '' })) })) });
const editor = () => createWeeklyAvailability(initial(), '/week');

test('selected days save directly while unrelated pending days remain unavailable', async () => {
    const state = editor();
    state.openEditor(1, 1);
    state.draft = { status: 'available', starts_at: '09:00', ends_at: '17:00' };
    const requests = [];
    state.transport = async (url, options) => {
        requests.push({ url, body: JSON.parse(options.body) });
        return { ok: true, status: 200, json: async () => ({ message: 'Guardado', weekly: { ...initial(), version: 'v2', barbers: structuredClone(state.barbers).map(barber => ({ ...barber, days: barber.days.map(day => day.weekday === 1 && day.barber_id === 1 ? { ...day, status: 'available', starts_at: '09:00', ends_at: '17:00' } : day) })) } }) };
    };
    assert.equal(await state.saveSelected(), true);
    assert.equal(requests[0].url, '/week');
    assert.deepEqual(requests[0].body.rows.map(row => [row.barber_id, row.weekday]), [[1, 1]]);
    assert.equal(state.rows.filter(row => row.status === 'pending').length, 3);
    assert.equal(state.version, 'v2');
    assert.equal(state.message, 'Guardado');
    assert.deepEqual(state.coverage(1), { barbers: 1, hours: '8' });
});

test('unconfigured days remain unavailable and contribute no coverage', () => {
    const state = editor();
    assert.equal(state.rows.filter(row => row.status === 'pending').length, 4);
    assert.deepEqual(state.coverage(1), { barbers: 0, hours: '0' });
    assert.equal(state.hours(state.barbers[0]), '0');
});

test('preselects clicked day and selection controls select or clear every day', () => {
    const state = editor();
    state.openEditor(1, 2);
    assert.deepEqual(state.targets, [2]);
    state.selectAllDays();
    assert.deepEqual(state.targets, [1, 2]);
    state.selectAllDays();
    assert.deepEqual(state.targets, []);
});

test('opening hours apply per selected day without changing other rows', () => {
    const state = editor();
    state.openEditor(1, 1);
    state.targets = [1, 2];
    state.useSelectedOpeningHours();
    assert.deepEqual(state.draft, { status: 'available', starts_at: '09:00', ends_at: '18:00' });
    assert.deepEqual(state.selectedRows().map(row => [row.starts_at, row.ends_at]), [['09:00', '18:00'], ['10:00', '16:00']]);
    assert.equal(state.cell(1, 1).status, 'pending');
    assert.equal(state.cell(2, 1).status, 'pending');
    assert.deepEqual(state.coverage(1), { barbers: 0, hours: '0' });
});

test('multi-day edit validates every target atomically', () => {
    const state = editor();
    state.openEditor(1, 1);
    state.targets = [1, 2];
    state.draft = { status: 'available', starts_at: '09:00', ends_at: '18:00' };
    assert.equal(state.applyDraft(), false);
    assert.equal(state.rows.filter(row => row.status === 'pending').length, 4);
    state.draft = { status: 'available', starts_at: '10:00', ends_at: '16:00' };
    assert.equal(state.applyDraft(), true);
    assert.equal(state.selectedRows().every(row => row.status === 'available'), true);
    assert.equal(state.selectedRows().every(row => state.valid(row)), true);
});

test('explicit free days are different from pending and carry zero hours', () => {
    const state = editor();
    state.openEditor(1, 1);
    state.draft.status = 'off';
    assert.equal(state.applyDraft(), true);
    assert.equal(state.cell(1, 1).status, 'pending');
    assert.equal(state.selectedRows()[0].status, 'off');
    assert.equal(state.hours(state.barbers[0]), '0');
});

test('copying affects only the destination barber and skips pending source days', () => {
    const state = editor();
    state.cell(1, 1).status = 'available';
    state.cell(1, 1).starts_at = '09:00';
    state.cell(1, 1).ends_at = '18:00';
    state.copyFrom = '1';
    state.copyTo = ['2'];
    state.message = 'Previous save';
    assert.equal(state.copyWeek(), true);
    assert.equal(state.message, '');
    assert.equal(state.cell(2, 1).status, 'pending');
    assert.deepEqual(state.targets, [1]);
    assert.equal(state.selectedRows()[0].status, 'available');
    assert.equal(state.selectedRows()[0].starts_at, '09:00');
    assert.deepEqual(state.draft, { status: 'available', starts_at: '09:00', ends_at: '18:00' });
    assert.equal(state.cell(2, 2).status, 'pending');
    assert.equal(state.copyWarning, 'Se omitieron los días sin configurar de Barber 1.');
});

test('conflicts are previewed before explicit confirmation and retained on failure', async () => {
    const state = editor();
    state.openEditor(1, 1);
    state.draft = { status: 'available', starts_at: '09:00', ends_at: '18:00' };
    let requests = [];
    const events = [];
    state.$dispatch = (name, detail) => events.push([name, detail]);
    state.transport = async (url, options) => {
        requests.push(JSON.parse(options.body));
        return { ok: false, status: 409, json: async () => ({ message: 'Citas afectadas', conflicts: [{ id: 8 }], confirmation: 'bound-token' }) };
    };
    await state.saveSelected();
    assert.equal(requests[0].confirmation, undefined);
    assert.equal(state.confirmation, 'bound-token');
    assert.deepEqual(events, []);
    assert.equal(state.targets.length, 1);
    await state.saveSelected(true);
    assert.equal(requests[1].confirmation, 'bound-token');
    state.openEditor(1, 1);
    assert.equal(state.confirmation, null);
    assert.equal(state.conflicts.length, 0);
});

test('invalid selected rows never fetch, failed saves retain the editor values, and concurrent saves are ignored', async () => {
    const state = editor();
    state.openEditor(1, 1);
    state.draft = { status: 'available', starts_at: '08:00', ends_at: '17:00' };
    let calls = 0;
    state.transport = async () => { calls++; throw new Error('Offline'); };
    assert.equal(await state.saveSelected(), false);
    assert.equal(calls, 0);
    assert.equal(state.editorError.length > 0, true);
    state.draft.starts_at = '09:00';
    let finish;
    state.transport = () => { calls++; return new Promise(resolve => { finish = resolve; }); };
    const first = state.saveSelected();
    assert.equal(await state.saveSelected(), false);
    assert.equal(calls, 1);
    assert.equal(state.draft.ends_at, '17:00');
    finish({ ok: false, status: 422, json: async () => ({ errors: { 'rows.0.starts_at': ['Invalid'] } }) });
    assert.equal(await first, false);
    assert.equal(state.draft.ends_at, '17:00');
    assert.match(state.editorError, /Invalid/);
});

test('failed save retains editor values and successful save applies the authoritative matrix', async () => {
    const state = editor();
    state.openEditor(1, 1);
    state.draft = { status: 'available', starts_at: '09:00', ends_at: '18:00' };
    state.transport = async () => { throw new Error('Offline'); };
    await state.saveSelected();
    assert.equal(state.saving, false);
    assert.equal(state.draft.ends_at, '18:00');
    state.transport = async () => ({ ok: true, json: async () => ({ message: 'Guardado', weekly: { ...initial(), version: 'v2', barbers: structuredClone(state.barbers).map(barber => ({ ...barber, days: barber.days.map(day => day.barber_id === 1 && day.weekday === 1 ? { ...day, status: 'available', starts_at: '09:00', ends_at: '18:00' } : day) })) } }) });
    assert.equal(await state.saveSelected(), true);
    assert.equal(state.version, 'v2');
    assert.equal(state.cell(1, 1).status, 'available');
});
