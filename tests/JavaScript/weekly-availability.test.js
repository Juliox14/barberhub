import test from 'node:test';
import assert from 'node:assert/strict';
import { createWeeklyAvailability } from '../../resources/js/weekly-availability.js';

const initial = () => ({ version: 'v1', days: [
    { weekday: 1, label: 'Lunes', opens_at: '09:00', closes_at: '18:00' },
    { weekday: 2, label: 'Martes', opens_at: '10:00', closes_at: '16:00' },
], barbers: [1, 2].map(id => ({ id, name: `Barber ${id}`, days: [1, 2].map(weekday => ({ barber_id: id, weekday, status: 'pending', starts_at: '', ends_at: '' })) })) });
const editor = () => createWeeklyAvailability(initial(), '/week');

test('missing days remain pending and block complete save', () => {
    const state = editor();
    assert.equal(state.pending, 4);
    assert.equal(state.canSave, false);
    assert.equal(state.hours(state.barbers[0]), '0');
});

test('apply opening hours uses each day bounds and marks unsaved cells', () => {
    const state = editor();
    state.applyOpening();
    assert.equal(state.pending, 0);
    assert.equal(state.canSave, true);
    assert.equal(state.changedCount, 4);
    assert.equal(state.hours(state.barbers[0]), '15');
    assert.equal(state.cell(1, 2).starts_at, '10:00');
});

test('multi-day edit validates every target atomically', () => {
    const state = editor();
    state.openEditor(1, 1);
    state.targets = [1, 2];
    state.draft = { status: 'available', starts_at: '09:00', ends_at: '18:00' };
    assert.equal(state.applyDraft(), false);
    assert.equal(state.pending, 4);
    state.draft = { status: 'available', starts_at: '10:00', ends_at: '16:00' };
    assert.equal(state.applyDraft(), true);
    assert.equal(state.pending, 2);
    assert.equal(state.hours(state.barbers[0]), '12');
});

test('explicit free days are different from pending and carry zero hours', () => {
    const state = editor();
    state.openEditor(1, 1);
    state.draft.status = 'off';
    assert.equal(state.applyDraft(), true);
    assert.equal(state.cell(1, 1).status, 'off');
    assert.equal(state.pending, 3);
    assert.equal(state.hours(state.barbers[0]), '0');
});

test('copying a week preserves states and does not save automatically', () => {
    const state = editor();
    state.applyOpening(1);
    state.copyFrom = '1';
    state.copyTo = ['2'];
    assert.equal(state.copyWeek(), true);
    assert.equal(state.pending, 0);
    assert.equal(state.hours(state.barbers[1]), '15');
    assert.equal(state.changedCount, 4);
});

test('conflicts are previewed before explicit confirmation and retained on failure', async () => {
    const state = editor();
    state.applyOpening();
    let requests = [];
    state.transport = async (url, options) => {
        requests.push(JSON.parse(options.body));
        return { ok: false, status: 409, json: async () => ({ message: 'Citas afectadas', conflicts: [{ id: 8 }], confirmation: 'bound-token' }) };
    };
    await state.save();
    assert.equal(requests[0].confirmation, undefined);
    assert.equal(state.confirmation, 'bound-token');
    assert.equal(state.dirty, true);
    await state.save(true);
    assert.equal(requests[1].confirmation, 'bound-token');
    state.applyOpening();
    assert.equal(state.confirmation, null);
    assert.equal(state.conflicts.length, 0);
});

test('failed save retains draft and successful save resets the baseline', async () => {
    const state = editor();
    state.applyOpening();
    state.transport = async () => { throw new Error('Offline'); };
    await state.save();
    assert.equal(state.dirty, true);
    assert.equal(state.saving, false);
    state.transport = async () => ({ ok: true, json: async () => ({ message: 'Guardado', weekly: { ...initial(), version: 'v2', barbers: structuredClone(state.barbers) } }) });
    await state.save();
    assert.equal(state.dirty, false);
    assert.equal(state.version, 'v2');
});
