import test from 'node:test';
import assert from 'node:assert/strict';
import { addDays, minuteLabel, slotAvailable, blockGeometry, layoutBlocks, createAgenda } from '../../resources/js/agenda.js';

function initializeAgendaWithAppointmentQuery(query, appointments) {
    const originalWindow = globalThis.window;
    const openedPanels = [];
    globalThis.window = {
        location: { href: `https://barvel.test/agenda${query}`, origin: 'https://barvel.test' },
        matchMedia: () => ({ matches: false }),
        history: { replaceState() {} },
        setInterval: () => 1,
        addEventListener() {},
    };
    const agenda = createAgenda({ date: '2026-10-05', view: 'day', filters: {}, appointments }, '/agenda');
    agenda.$el = { addEventListener() {} };
    const pendingTicks = [];
    agenda.$nextTick = callback => pendingTicks.push(callback);
    agenda.fitViewport = () => {};
    agenda.showPanel = id => openedPanels.push(id);

    return { agenda, openedPanels, flushNextTick: () => { while (pendingTicks.length) { pendingTicks.shift()(); } }, restoreWindow: () => { globalThis.window = originalWindow; } };
}

test('temporal navigation preserves calendar dates across month and year boundaries', () => {
    assert.equal(addDays('2026-12-31', 1), '2027-01-01');
    assert.equal(addDays('2026-03-02', -7), '2026-02-23');
    assert.equal(minuteLabel(555), '09:15');
});

test('real duration controls appointment placement and height', () => {
    assert.deepEqual(blockGeometry({ start: 555, end: 600 }, 540), { top: 18.75, height: 56.25 });
});

test('adaptive day summary is enabled only for one visible barber and counts active filters', () => {
    for (const count of [1, 2, 4, 6]) {
        const agenda = createAgenda({ view: 'day', filters: { barber_id: '', service_id: null, status: '' }, barbers: Array.from({ length: count }, (_, index) => ({ id: index + 1 })), appointments: [] }, '/agenda');
        assert.equal(agenda.singleBarberDay, count === 1);
        assert.equal(agenda.activeFilterCount, 0);
        agenda.filters = { barber_id: '1', service_id: '3', status: 'scheduled' };
        assert.equal(agenda.singleBarberDay, true);
        assert.equal(agenda.activeFilterCount, 3);
        agenda.view = 'week';
        assert.equal(agenda.singleBarberDay, false);
        agenda.view = 'list';
        assert.equal(agenda.singleBarberDay, false);
    }
});

test('next appointment uses real scheduled records in the selected day and barber, not list sort order', () => {
    const agenda = createAgenda({ date: '2026-12-01', view: 'day', now: '2026-12-01T10:00', filters: {}, barbers: [{ id: 1 }], days: [{ date: '2026-12-01', windows: [{ barber_id: 1, start: 540, end: 1080 }] }], appointments: [
        { id: 1, barber_id: 1, date: '2026-12-01', starts_at: '2026-12-01T13:00', status: 'scheduled' },
        { id: 2, barber_id: 1, date: '2026-12-01', starts_at: '2026-12-01T11:00', status: 'cancelled' },
        { id: 3, barber_id: 1, date: '2026-12-01', starts_at: '2026-12-01T09:00', status: 'scheduled' },
        { id: 4, barber_id: 1, date: '2026-12-01', starts_at: '2026-12-01T12:00', status: 'scheduled' },
        { id: 5, barber_id: 2, date: '2026-12-01', starts_at: '2026-12-01T10:30', status: 'scheduled' },
        { id: 6, barber_id: 1, date: '2026-12-02', starts_at: '2026-12-02T10:30', status: 'scheduled' },
    ] }, '/agenda');
    assert.equal(agenda.nextAppointment.id, 4);
    assert.deepEqual(agenda.dayWindow, { barber_id: 1, start: 540, end: 1080 });
    agenda.data.appointments = [];
    assert.equal(agenda.nextAppointment, null);
    agenda.data.days[0].windows = [];
    assert.equal(agenda.dayWindow, null);
});

test('dates use readable Mexican Spanish and density remains proportional for every duration', () => {
    const agenda = createAgenda({ date: '2026-12-01', today: '2026-12-01', view: 'day', filters: {} }, '/agenda');
    assert.equal(agenda.toolbarDate, 'Martes, 1 de diciembre');
    assert.equal(agenda.pixelOffset(60), 75);
    for (const duration of [15, 30, 45, 60, 90, 120]) {
        assert.equal(blockGeometry({ start: 540, end: 540 + duration }, 540).height, duration * 1.25);
    }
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

test('barber header occupancy clips and unions scheduled intervals against real work windows', () => {
    const agenda = createAgenda({
        date: '2026-10-05',
        days: [{ date: '2026-10-05', windows: [
            { barber_id: 1, start: 500, end: 600 },
            { barber_id: 1, start: 550, end: 650 },
            { barber_id: 2, start: 500, end: 650 },
        ] }],
        busy: [
            { id: 1, barber_id: 1, date: '2026-10-05', start: 450, end: 510 },
            { id: 2, barber_id: 1, date: '2026-10-05', start: 505, end: 530 },
            { id: 3, barber_id: 1, date: '2026-10-05', start: 580, end: 620 },
            { id: 4, barber_id: 2, date: '2026-10-05', start: 500, end: 650 },
            { id: 5, barber_id: 1, date: '2026-10-06', start: 500, end: 650 },
        ],
        appointments: [],
    }, '/agenda');

    assert.deepEqual(agenda.barberMetrics(agenda.data.days[0], 1), { available: 150, occupied: 70, occupancy: 46.7 });
    assert.deepEqual(agenda.barberMetrics(agenda.data.days[0], 3), { available: 0, occupied: 0, occupancy: 0 });
});

test('sidebar status distribution counts only actual statuses for the selected barber and day', () => {
    const agenda = createAgenda({ date: '2026-10-05', appointments: [
        { id: 1, date: '2026-10-05', barber_id: 1, status: 'scheduled' },
        { id: 2, date: '2026-10-05', barber_id: 1, status: 'scheduled' },
        { id: 3, date: '2026-10-05', barber_id: 1, status: 'completed' },
        { id: 4, date: '2026-10-05', barber_id: 1, status: 'cancelled' },
        { id: 5, date: '2026-10-05', barber_id: 1, status: 'no_show' },
        { id: 6, date: '2026-10-05', barber_id: 2, status: 'scheduled' },
        { id: 7, date: '2026-10-06', barber_id: 1, status: 'completed' },
        { id: 8, date: '2026-10-05', barber_id: 1, status: 'unknown' },
    ] }, '/agenda');

    assert.deepEqual(agenda.statusCounts('2026-10-05', 1), { scheduled: 2, completed: 1, cancelled: 1, no_show: 1 });
    assert.deepEqual(agenda.statusCounts('2026-10-05', 2), { scheduled: 1, completed: 0, cancelled: 0, no_show: 0 });
});

test('day summary can be collapsed and reopened without changing the calendar view', () => {
    const agenda = createAgenda({ view: 'day', appointments: [] }, '/agenda');
    agenda.$refs = { summaryCollapse: { focus() {} }, summaryReopen: { focus() {} } };
    agenda.$nextTick = callback => callback();

    assert.equal(agenda.summaryOpen, true);
    agenda.toggleSummary();
    assert.equal(agenda.summaryOpen, false);
    agenda.toggleSummary();
    assert.equal(agenda.summaryOpen, true);
    assert.equal(agenda.view, 'day');
});

test('summary collapse and reopen move keyboard focus to the visible toggle', () => {
    const agenda = createAgenda({ view: 'day', appointments: [] }, '/agenda');
    const focused = [];
    agenda.$refs = {
        summaryCollapse: { focus: () => focused.push('collapse') },
        summaryReopen: { focus: () => focused.push('reopen') },
    };
    agenda.$nextTick = callback => callback();

    agenda.toggleSummary();
    assert.deepEqual(focused, ['reopen']);
    agenda.toggleSummary();

    assert.deepEqual(focused, ['reopen', 'collapse']);
    assert.equal(agenda.view, 'day');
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
        assert.equal(agenda.error, 'No se pudo confirmar la operación. Revisa tu sesión y actualiza la agenda antes de repetirla.');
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

test('filter popover focuses its first control and restores the trigger on Escape or Done', () => {
    const agenda = createAgenda({ filters: {} }, '/agenda');
    const focused = [];
    agenda.$nextTick = callback => callback();
    agenda.$refs = { filtersPanel: { querySelector: () => ({ focus: () => focused.push('select') }) }, filterTrigger: { focus: () => focused.push('trigger') } };
    agenda.toggleFilters();
    assert.equal(agenda.filtersOpen, true);
    agenda.closeFilters();
    assert.equal(agenda.filtersOpen, false);
    assert.deepEqual(focused, ['select', 'trigger']);
});

test('calendar viewport accounts for layout padding and footer without a second page-height calendar', () => {
    const agenda = createAgenda({ filters: {} }, '/agenda');
    const originalWindow = globalThis.window;
    let height;
    const main = { nextElementSibling: { tagName: 'FOOTER', getBoundingClientRect: () => ({ height: 40 }) } };
    agenda.$el = { closest: () => main, getBoundingClientRect: () => ({ top: 100 }), style: { setProperty: (name, value) => { assert.equal(name, '--agenda-height'); height = value; } } };
    globalThis.window = { innerHeight: 900, scrollY: 20, getComputedStyle: () => ({ paddingBottom: '32px' }) };
    try {
        agenda.fitViewport();
        assert.equal(height, '708px');
    } finally { globalThis.window = originalWindow; }
});

test('viewport tracking follows surrounding banners and is removed with the existing refresh timer', () => {
    const agenda = createAgenda({ date: '2026-12-01', view: 'day', filters: {} }, '/agenda');
    const originalWindow = globalThis.window;
    const observed = [];
    const events = [];
    const footer = { tagName: 'FOOTER', getBoundingClientRect: () => ({ height: 40 }) };
    const banner = { previousElementSibling: null };
    agenda.$el = { previousElementSibling: banner, closest: () => ({ nextElementSibling: footer }), getBoundingClientRect: () => ({ top: 100 }), style: { setProperty() {} }, addEventListener() {} };
    agenda.$nextTick = callback => callback();
    globalThis.window = {
        location: { href: 'https://barvel.test/agenda?view=day' }, matchMedia: () => ({ matches: false }),
        setInterval: (_callback, period) => { assert.equal(period, 30000); return 7; }, clearInterval: id => { assert.equal(id, 7); },
        addEventListener: name => events.push(`add:${name}`), removeEventListener: name => events.push(`remove:${name}`),
        innerHeight: 900, scrollY: 0, getComputedStyle: () => ({ paddingBottom: '32px' }),
        ResizeObserver: class { observe(element) { observed.push(element); } disconnect() { events.push('disconnect'); } },
    };
    try {
        agenda.init();
        assert.deepEqual(observed, [banner, footer]);
        agenda.destroy();
        assert.deepEqual(events, ['add:popstate', 'add:resize', 'remove:popstate', 'remove:resize', 'disconnect']);
    } finally { globalThis.window = originalWindow; }
});

test('weekly availability preserves each barber work window instead of collapsing to one boolean', () => {
    const agenda = createAgenda({ date: '2026-10-05', view: 'week', now: '2026-10-05T08:00', filters: {}, barbers: [{ id: 1 }, { id: 2 }], busy: [{ id: 7, date: '2026-10-05', barber_id: 1, start: 540, end: 600 }], days: [{ date: '2026-10-05', closed: false, windows: [{ barber_id: 1, start: 540, end: 720 }, { barber_id: 2, start: 630, end: 780 }] }] }, '/agenda');

    assert.deepEqual(agenda.weekAvailability(agenda.data.days[0], 555), [{ barberId: 1, available: false }, { barberId: 2, available: false }]);
    assert.deepEqual(agenda.weekAvailability(agenda.data.days[0], 615), [{ barberId: 1, available: true }, { barberId: 2, available: false }]);
    assert.equal(agenda.weekSlotState(agenda.data.days[0], 615), 'partial');
    assert.equal(agenda.weekSlotState(agenda.data.days[0], 645), 'available');
    const closed = { date: '2026-10-06', closed: true, windows: [] };
    assert.deepEqual(agenda.weekAvailability(closed, 555), []);
    assert.equal(agenda.weekSlotState(closed, 555), 'unavailable');
});

test('weekly availability chooser exposes each barber and refuses unavailable selections', () => {
    const day = { date: '2026-10-05', closed: false, windows: [
        { barber_id: 1, start: 540, end: 720 },
        { barber_id: 2, start: 630, end: 780 },
        { barber_id: 3, start: 540, end: 720 },
    ] };
    const agenda = createAgenda({ date: day.date, now: '2026-10-05T08:00', view: 'week', filters: {}, barbers: [{ id: 1, name: 'Gravy' }, { id: 2, name: 'Sheco' }, { id: 3, name: 'Gray' }], busy: [
        { id: 7, date: day.date, barber_id: 1, start: 540, end: 600 },
        { id: 8, date: day.date, barber_id: 3, start: 540, end: 600 },
    ], days: [day] }, '/agenda');
    const created = [];
    agenda.createAt = (...args) => created.push(args);

    assert.deepEqual(agenda.weekChooserOptions(day, 615), [
        { barberId: 1, barberName: 'Gravy', available: true, window: { start: 540, end: 720 } },
        { barberId: 2, barberName: 'Sheco', available: false, window: null },
        { barberId: 3, barberName: 'Gray', available: true, window: { start: 540, end: 720 } },
    ]);
    assert.equal(agenda.weekSlotState(day, 615), 'partial');
    assert.equal(agenda.chooseWeekBarber(day, 2, 615), false);
    assert.deepEqual(created, []);
    assert.equal(agenda.chooseWeekBarber(day, 1, 615), true);
    assert.deepEqual(created, [[day, 1, 615]]);
    assert.equal(agenda.chooseWeekBarber({ ...day, closed: true }, 2, 645), false);
    assert.deepEqual(created, [[day, 1, 615]]);
});

test('weekly drag drop keeps its appointment selection through dragend and chooser selection', () => {
    const day = { date: '2026-10-05', windows: [{ barber_id: 1, start: 540, end: 720 }] };
    const appointment = { id: 9, date: day.date, barber_id: 1, start: 615, end: 660, can_reschedule: true };
    const focused = [];
    const agenda = createAgenda({ date: day.date, now: '2026-10-05T08:00', view: 'week', filters: {}, barbers: [{ id: 1, name: 'Gravy' }], days: [day], busy: [{ id: 9, date: day.date, barber_id: 1, start: 615, end: 660 }], appointments: [appointment] }, '/agenda');
    agenda.$nextTick = callback => callback();
    agenda.$refs = { weekCalendar: { querySelectorAll: () => [] } };
    agenda.rescheduleAt = (...args) => { agenda.rescheduled = args; };
    agenda.createAt = (...args) => { agenda.created = args; };
    const dropTarget = { focus: () => focused.push('drop-target') };
    agenda.dragging = appointment.id;

    agenda.openWeekChooser(day, 615, dropTarget);
    agenda.dragging = null;

    assert.equal(agenda.weekChooser.appointmentId, appointment.id);
    assert.equal(agenda.weekChooserOptions(day, 615, agenda.weekChooser.appointmentId)[0].available, true);
    assert.equal(agenda.chooseWeekBarber(day, 1, 615), true);
    assert.deepEqual(agenda.rescheduled, [day, 1, 615, appointment]);
    assert.equal(agenda.created, undefined);
    assert.deepEqual(focused, ['drop-target']);
});

test('available week slots prefill the selected date and barber while exact appointment matching stays intact', () => {
    const agenda = createAgenda({ date: '2026-10-05', view: 'week', filters: {}, barbers: [{ id: 1 }], appointments: [
        { id: 1, date: '2026-10-05', barber_id: 1 },
        { id: 2, date: '2026-10-05', barber_id: '1' },
        { id: 3, date: '2026-10-06', barber_id: 1 },
    ] }, '/agenda');
    const dispatched = [];
    agenda.$dispatch = (name, detail) => dispatched.push({ name, detail });
    agenda.showPanel = id => { agenda.openedPanel = id; };

    agenda.createAt({ date: '2026-10-06' }, 2, 615);

    assert.deepEqual(dispatched, [{ name: 'agenda-create-prefill', detail: { date: '2026-10-06', startsAt: '2026-10-06T10:15', barberId: 2 } }]);
    assert.equal(agenda.openedPanel, 'create-appointment');
    assert.deepEqual(agenda.appointmentsFor('2026-10-05', 1).map(item => item.id), [1]);
    assert.deepEqual(agenda.weekAppointments('2026-10-05').map(item => item.id), [1]);
});

test('week appointments use overlap-only lanes across all visible barbers, independent of barber count', () => {
    for (const barberCount of [1, 2, 6]) {
        const agenda = createAgenda({ date: '2026-10-05', view: 'week', filters: {}, barbers: Array.from({ length: barberCount }, (_, index) => ({ id: index + 1 })), days: [{ date: '2026-10-05', opens_at: 540, closes_at: 1080, windows: [] }], appointments: [
            { id: 1, date: '2026-10-05', barber_id: 1, start: 570, end: 615 },
            { id: 2, date: '2026-10-05', barber_id: barberCount, start: 630, end: 675 },
        ] }, '/agenda');

        assert.deepEqual(agenda.weekStyle(agenda.data.appointments[0]), { top: '37.5px', height: '56.25px', left: 'calc(0% + 2px)', right: 'calc(0% + 2px)' });
        assert.deepEqual(agenda.weekStyle(agenda.data.appointments[1]), { top: '112.5px', height: '56.25px', left: 'calc(0% + 2px)', right: 'calc(0% + 2px)' });
    }

    const overlapping = createAgenda({ date: '2026-10-05', view: 'week', filters: {}, barbers: [{ id: 1 }, { id: 2 }, { id: 3 }, { id: 4 }, { id: 5 }, { id: 6 }], days: [{ date: '2026-10-05', opens_at: 540, closes_at: 1080, windows: [] }], appointments: [
        { id: 1, date: '2026-10-05', barber_id: 1, start: 570, end: 630 },
        { id: 2, date: '2026-10-05', barber_id: 6, start: 600, end: 645 },
    ] }, '/agenda');
    assert.deepEqual(overlapping.weekStyle(overlapping.data.appointments[0]), { top: '37.5px', height: '75px', left: 'calc(0% + 2px)', right: 'calc(50% + 2px)' });
    assert.deepEqual(overlapping.weekStyle(overlapping.data.appointments[1]), { top: '75px', height: '56.25px', left: 'calc(50% + 2px)', right: 'calc(0% + 2px)' });
});

test('weekly overlaps use shared lateral lanes even when assigned to the same barber', () => {
    const agenda = createAgenda({ date: '2026-10-05', view: 'week', filters: {}, barbers: [{ id: 1 }, { id: 2 }], days: [{ date: '2026-10-05', opens_at: 540, closes_at: 1080, windows: [] }], appointments: [
        { id: 1, date: '2026-10-05', barber_id: 1, start: 570, end: 630 },
        { id: 2, date: '2026-10-05', barber_id: 1, start: 585, end: 615 },
    ] }, '/agenda');

    assert.deepEqual(agenda.weekStyle(agenda.data.appointments[0]), { top: '37.5px', height: '75px', left: 'calc(0% + 2px)', right: 'calc(50% + 2px)' });
    assert.deepEqual(agenda.weekStyle(agenda.data.appointments[1]), { top: '56.25px', height: '37.5px', left: 'calc(50% + 2px)', right: 'calc(0% + 2px)' });
});

test('weekly current-time indicator follows the current day inside the selected week', () => {
    const agenda = createAgenda({ date: '2026-10-05', today: '2026-10-07', now: '2026-10-07T10:15', timezone: 'UTC', days: [
        { date: '2026-10-05', opens_at: 540, closes_at: 1080 },
        { date: '2026-10-07', opens_at: 540, closes_at: 1080 },
    ], filters: {}, appointments: [] }, '/agenda');
    agenda.clock = new Date('2026-10-07T10:15:00Z');

    assert.equal(agenda.nowWithinRange, true);
    assert.equal(agenda.showNow, false);
});

test('weekly appointments use the shared vertical scale and separate simultaneous barbers laterally', () => {
    const agenda = createAgenda({ date: '2026-10-05', view: 'week', filters: {}, barbers: [{ id: 1 }, { id: 2 }], days: [{ date: '2026-10-05', opens_at: 540, closes_at: 1080, windows: [] }], appointments: [
        { id: 1, date: '2026-10-05', barber_id: 1, start: 570, end: 630 },
        { id: 2, date: '2026-10-05', barber_id: 2, start: 600, end: 645 },
    ] }, '/agenda');

    assert.deepEqual(agenda.weekStyle(agenda.data.appointments[0]), { top: '37.5px', height: '75px', left: 'calc(0% + 2px)', right: 'calc(50% + 2px)' });
    assert.deepEqual(agenda.weekStyle(agenda.data.appointments[1]), { top: '75px', height: '56.25px', left: 'calc(50% + 2px)', right: 'calc(0% + 2px)' });
});

test('expired appointments follow the live barbershop clock and remain accessible without changing status', () => {
    const agenda = createAgenda({ now: '2026-10-05T08:00', timezone: 'America/Mexico_City', today: '2026-10-05', filters: {}, appointments: [] }, '/agenda');
    agenda.clock = new Date('2026-10-05T16:05:00Z');
    const item = { id: 4, date: '2026-10-05', start: 555, end: 600, status: 'scheduled', customer_name: 'Sheco', service_name: 'Corte', barber_name: 'Sam', status_label: 'Programada' };

    assert.equal(agenda.expiredScheduled(item), true);
    assert.match(agenda.appointmentLabel(item), /Pendiente de registrar resultado/);
    assert.equal(item.status, 'scheduled');
    assert.equal(agenda.expiredScheduled({ ...item, end: 615 }), false);
    assert.equal(agenda.expiredScheduled({ ...item, status: 'completed' }), false);
});

test('past slots include previous dates without treating future dates or closed hours as elapsed', () => {
    const agenda = createAgenda({ today: '2026-10-05', timezone: 'UTC', filters: {}, days: [], appointments: [] }, '/agenda');
    agenda.clock = new Date('2026-10-05T10:00:00Z');

    assert.equal(agenda.slotPast({ date: '2026-10-04' }, 900), true);
    assert.equal(agenda.slotPast({ date: '2026-10-05' }, 585), true);
    assert.equal(agenda.slotPast({ date: '2026-10-06' }, 540), false);
});

test('agenda title reflects own-access scope and sorting stays within supported backend keys', () => {
    const agenda = createAgenda({ permissions: { manage: false }, view: 'list', filters: {} }, '/agenda');

    assert.equal(agenda.title, 'Mi agenda');
    agenda.data.permissions.manage = true;
    assert.equal(agenda.title, 'Agenda');
    agenda.load = () => {};
    assert.equal(agenda.sortBy('service'), true);
    assert.equal(agenda.sortBy('duration'), false);
    assert.equal(agenda.sort, 'service');
});

test('native sort hrefs preserve current date, view and filters with the next supported direction', () => {
    const agenda = createAgenda({ date: '2026-10-05', view: 'list', filters: { barber_id: '4', service_id: '8', status: 'scheduled' }, appointments: [] }, '/barbershops/2/appointments');
    agenda.sort = 'customer';
    agenda.direction = 'asc';
    const originalWindow = globalThis.window;
    globalThis.window = { location: { origin: 'https://barvel.test' } };

    try {
        const nextService = new URL(agenda.sortUrl('service'), globalThis.window.location.origin);
        const nextCustomer = new URL(agenda.sortUrl('customer'), globalThis.window.location.origin);

        assert.equal(nextService.searchParams.get('date'), '2026-10-05');
        assert.equal(nextService.searchParams.get('view'), 'list');
        assert.equal(nextService.searchParams.get('barber_id'), '4');
        assert.equal(nextService.searchParams.get('service_id'), '8');
        assert.equal(nextService.searchParams.get('status'), 'scheduled');
        assert.equal(nextService.searchParams.get('sort'), 'service');
        assert.equal(nextService.searchParams.get('direction'), 'asc');
        assert.equal(nextCustomer.searchParams.get('direction'), 'desc');
        agenda.date = '2026-10-06';
        agenda.view = 'week';
        assert.equal(new URL(agenda.sortUrl('time'), globalThis.window.location.origin).searchParams.get('date'), '2026-10-06');
        assert.equal(new URL(agenda.sortUrl('time'), globalThis.window.location.origin).searchParams.get('view'), 'week');
        let prevented = false;
        let loads = 0;
        agenda.load = () => { loads++; };
        assert.equal(agenda.sortLinkClick({ button: 0, metaKey: true, preventDefault: () => { prevented = true; } }, 'customer'), false);
        assert.equal(prevented, false);
        assert.equal(agenda.sortLinkClick({ button: 0, preventDefault: () => { prevented = true; } }, 'time'), true);
        assert.equal(prevented, true);
        assert.equal(agenda.sort, 'time');
        assert.equal(agenda.direction, 'asc');
        assert.equal(loads, 1);
    } finally { globalThis.window = originalWindow; }
});

test('normal agenda initialization does not select or open an appointment', () => {
    const { agenda, openedPanels, restoreWindow } = initializeAgendaWithAppointmentQuery('', [{ id: 9 }]);

    try {
        agenda.init();

        assert.equal(agenda.selectedId, null);
        assert.deepEqual(openedPanels, []);
    } finally { restoreWindow(); }
});

test('a valid appointment query opens only the matching authorized row and never reopens after refresh', async () => {
    const item = { id: 9, starts_at: '2026-10-05T10:00', barber_id: 3 };
    const { agenda, openedPanels, flushNextTick, restoreWindow } = initializeAgendaWithAppointmentQuery('?appointment=9', [item]);
    const originalFetch = globalThis.fetch;
    globalThis.fetch = async () => ({ ok: true, json: async () => ({ ...agenda.data, appointments: [item] }) });

    try {
        agenda.init();

        assert.equal(agenda.selectedId, null, 'wait for child drawer listeners before selecting the appointment');
        assert.deepEqual(openedPanels, [], 'do not dispatch the open event during Alpine initialization');
        flushNextTick();
        assert.equal(agenda.selectedId, 9);
        assert.equal(agenda.selected, item);
        assert.equal(agenda.rescheduleStart, item.starts_at);
        assert.equal(agenda.rescheduleBarber, '3');
        assert.deepEqual(openedPanels, ['agenda-details']);

        agenda.selectedId = null;
        assert.equal(await agenda.load(false), true);
        assert.equal(agenda.selectedId, null);
        assert.deepEqual(openedPanels, ['agenda-details']);
    } finally {
        globalThis.fetch = originalFetch;
        restoreWindow();
    }
});

test('malformed and non-positive appointment queries remain inert', () => {
    for (const query of ['not-a-number', '0', '-9', '1.5', '9007199254740992']) {
        const { agenda, openedPanels, restoreWindow } = initializeAgendaWithAppointmentQuery(`?appointment=${encodeURIComponent(query)}`, [{ id: 9 }]);
        try {
            agenda.init();
            assert.equal(agenda.selectedId, null, query);
            assert.deepEqual(openedPanels, [], query);
        } finally { restoreWindow(); }
    }
});

test('an appointment outside the authorized agenda dataset is not opened', () => {
    const { agenda, openedPanels, restoreWindow } = initializeAgendaWithAppointmentQuery('?appointment=88', [{ id: 9 }]);

    try {
        agenda.init();

        assert.equal(agenda.selectedId, null);
        assert.deepEqual(openedPanels, []);
    } finally { restoreWindow(); }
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
