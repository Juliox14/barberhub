import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';
import vm from 'node:vm';

const profileSource = await readFile(new URL('../../resources/js/customer-profile.js', import.meta.url), 'utf8');

class MockDialog {
    open = false;
    listeners = new Map();
    showModalCalls = 0;
    closeCalls = 0;
    closeButtons = [
        { addEventListener: (name, handler) => this.closeButtonHandler = handler },
        { addEventListener: (name, handler) => this.keepButtonHandler = handler },
    ];

    addEventListener(name, handler) {
        this.listeners.set(name, handler);
    }

    querySelector(selector) {
        if (selector === '[data-dialog-close]') return this.closeButtons[0];
        if (selector === '[data-upcoming-cancel-form]') return this.cancelForm ?? null;
        if (selector === '[data-upcoming-cancel-form][aria-busy="true"]') {
            return this.cancelForm?.getAttribute('aria-busy') === 'true' ? this.cancelForm : null;
        }
        return null;
    }

    querySelectorAll(selector) {
        return selector === '[data-dialog-close]' ? this.closeButtons : [];
    }

    showModal() {
        this.open = true;
        this.showModalCalls++;
    }

    close() {
        this.open = false;
        this.closeCalls++;
    }
}

function createProfile({ openDialog = null, fetchImplementation = undefined } = {}) {
    const preferencesDialog = new MockDialog();
    const remindersDialog = new MockDialog();
    const cancelDialog = new MockDialog();
    const cancelStatus = { textContent: '' };
    const cancelSubmit = { disabled: false };
    const cancelForm = {
        action: 'https://barberhub.test/barbershops/shop/appointments/17/manage/cancel?signature=signed',
        attributes: new Map(),
        dataset: {},
        listeners: new Map(),
        addEventListener(name, handler) {
            this.listeners.set(name, handler);
        },
        querySelector(selector) {
            return selector === '[data-cancel-submit]' ? cancelSubmit : cancelStatus;
        },
        setAttribute(name, value) {
            this.attributes.set(name, value);
        },
        removeAttribute(name) {
            this.attributes.delete(name);
        },
        getAttribute(name) {
            return this.attributes.get(name) ?? null;
        },
    };
    cancelDialog.cancelForm = cancelForm;
    const triggers = [
        { dataset: { dialogOpen: 'preferences-dialog' }, listeners: new Map() },
        { dataset: { dialogOpen: 'reminders-dialog' }, listeners: new Map() },
    ];
    for (const trigger of triggers) {
        trigger.addEventListener = (name, handler) => trigger.listeners.set(name, handler);
        trigger.click = () => trigger.listeners.get('click')();
    }
    const dialogs = new Map([
        ['#preferences-dialog', preferencesDialog],
        ['#reminders-dialog', remindersDialog],
        ['#cancel-appointment-17', cancelDialog],
    ]);
    const root = {
        dataset: { profileUrl: '/barbershops/shop/profile', ...(openDialog ? { openDialog } : {}) },
        querySelectorAll(selector) {
            if (selector === '[data-dialog-open]') return triggers;
            if (selector === '[data-upcoming-cancel-form]') return [cancelForm];
            return [preferencesDialog, remindersDialog, cancelDialog];
        },
        querySelector(selector) {
            return dialogs.get(selector) ?? null;
        },
    };
    const assignedLocations = [];
    const fetchCalls = [];
    const window = {
        listeners: new Map(),
        location: {
            href: 'https://barberhub.test/barbershops/shop/profile',
            origin: 'https://barberhub.test',
            assign: (target) => assignedLocations.push(target),
        },
        addEventListener(name, handler) {
            this.listeners.set(name, handler);
        },
    };
    if (fetchImplementation) {
        window.fetch = (url, options) => {
            fetchCalls.push({ url, options });
            return fetchImplementation(url, options);
        };
    }
    class MockFormData {
        constructor(form) {
            this.form = form;
        }
    }
    const document = { querySelector: () => root };

    vm.runInNewContext(profileSource, {
        CSS: { escape: (value) => value },
        document,
        window,
        URL,
        FormData: MockFormData,
        HTMLDialogElement: MockDialog,
    });

    return {
        assignedLocations,
        cancelDialog,
        cancelForm,
        cancelStatus,
        cancelSubmit,
        fetchCalls,
        preferencesDialog,
        remindersDialog,
        triggers,
        window,
    };
}

function submitEvent() {
    return {
        defaultPrevented: false,
        preventDefault() {
            this.defaultPrevented = true;
        },
    };
}

function successfulRedirect() {
    return {
        ok: true,
        redirected: true,
        status: 200,
        url: 'https://barberhub.test/barbershops/shop/appointments/17/manage',
    };
}

test('profile triggers open their associated modal dialogs once', () => {
    const { preferencesDialog, remindersDialog, triggers } = createProfile();

    triggers[0].click();
    triggers[0].click();
    triggers[1].click();

    assert.equal(preferencesDialog.open, true);
    assert.equal(preferencesDialog.showModalCalls, 1);
    assert.equal(remindersDialog.open, true);
    assert.equal(remindersDialog.showModalCalls, 1);
});

test('profile dialog close controls and backdrop dismiss without closing on dialog content clicks', () => {
    const { preferencesDialog, triggers } = createProfile();

    triggers[0].click();
    preferencesDialog.closeButtonHandler();
    assert.equal(preferencesDialog.open, false);
    assert.equal(preferencesDialog.closeCalls, 1);

    triggers[0].click();
    preferencesDialog.listeners.get('click')({ target: {} });
    assert.equal(preferencesDialog.closeCalls, 1);

    preferencesDialog.listeners.get('click')({ target: preferencesDialog });
    assert.equal(preferencesDialog.open, false);
    assert.equal(preferencesDialog.closeCalls, 2);
});

test('cancel uses a guarded same-origin request, keeps pending state, reports rejection, and allows explicit retry', async () => {
    let resolveFirstRequest;
    let fetchCount = 0;
    const profile = createProfile({
        fetchImplementation: () => {
            fetchCount++;
            if (fetchCount === 1) {
                return new Promise((resolve) => resolveFirstRequest = resolve);
            }
            return Promise.resolve(successfulRedirect());
        },
    });
    const submit = profile.cancelForm.listeners.get('submit');
    const firstEvent = submitEvent();
    const firstRequest = submit(firstEvent);

    assert.equal(firstEvent.defaultPrevented, true);
    assert.equal(profile.cancelSubmit.disabled, true);
    assert.equal(profile.cancelForm.getAttribute('aria-busy'), 'true');
    assert.equal(profile.cancelStatus.textContent, 'Cancelando tu cita…');
    assert.equal(profile.fetchCalls[0].options.method, 'POST');
    assert.equal(profile.fetchCalls[0].options.credentials, 'same-origin');
    assert.equal(profile.fetchCalls[0].options.headers.Accept, 'application/json');
    assert.equal(profile.fetchCalls[0].options.body.form, profile.cancelForm);
    assert.equal(profile.fetchCalls[0].url, profile.cancelForm.action);

    profile.cancelDialog.open = true;
    profile.cancelDialog.keepButtonHandler();
    profile.cancelDialog.listeners.get('click')({ target: profile.cancelDialog });
    const cancelEvent = { defaultPrevented: false, preventDefault() { this.defaultPrevented = true; } };
    profile.cancelDialog.listeners.get('cancel')(cancelEvent);
    assert.equal(profile.cancelDialog.closeCalls, 0);
    assert.equal(cancelEvent.defaultPrevented, true);

    const duplicateEvent = submitEvent();
    await submit(duplicateEvent);
    assert.equal(duplicateEvent.defaultPrevented, true);
    assert.equal(fetchCount, 1);

    resolveFirstRequest({ ok: false, redirected: false, status: 404 });
    await firstRequest;
    assert.match(profile.cancelStatus.textContent, /12 horas|actualiza/i);
    assert.equal(profile.cancelSubmit.disabled, false);
    assert.equal(profile.cancelForm.getAttribute('aria-busy'), null);
    assert.deepEqual(profile.assignedLocations, []);

    const retryEvent = submitEvent();
    await submit(retryEvent);
    assert.equal(fetchCount, 2);
    assert.deepEqual(profile.assignedLocations, ['/barbershops/shop/profile']);
    assert.equal(profile.cancelStatus.textContent, 'Cancelando tu cita…');
});

test('cancel failures from authorization, CSRF, validation, server, and network stay inline and retryable', async (t) => {
    const cases = [
        ['403', { status: 403, ok: false, redirected: false }, /enlace|validar/i],
        ['419', { status: 419, ok: false, redirected: false }, /sesión|actualiza/i],
        ['422', { status: 422, ok: false, redirected: false, json: async () => ({ errors: { appointment: ['No se puede cancelar ahora.'] } }) }, /No se puede cancelar ahora/],
        ['server', { status: 500, ok: false, redirected: false }, /confirmar|actualiza/i],
        ['unrelated redirect', { status: 200, ok: true, redirected: true, url: 'https://barberhub.test/login' }, /confirmar|actualiza/i],
        ['network', new TypeError('offline'), /conectar|confirmar/i],
    ];

    for (const [name, outcome, expectedMessage] of cases) {
        await t.test(name, async () => {
            const profile = createProfile({
                fetchImplementation: () => outcome instanceof Error ? Promise.reject(outcome) : Promise.resolve(outcome),
            });
            const event = submitEvent();

            await profile.cancelForm.listeners.get('submit')(event);

            assert.equal(event.defaultPrevented, true);
            assert.match(profile.cancelStatus.textContent, expectedMessage);
            assert.equal(profile.cancelSubmit.disabled, false);
            assert.equal(profile.cancelForm.getAttribute('aria-busy'), null);
            assert.deepEqual(profile.assignedLocations, []);
        });
    }
});

test('native form submission remains available when fetch is unavailable and bfcache restores retry controls', () => {
    const profile = createProfile();
    const event = submitEvent();

    profile.cancelForm.listeners.get('submit')(event);

    assert.equal(event.defaultPrevented, false);
    assert.equal(profile.cancelSubmit.disabled, true);
    assert.equal(profile.cancelStatus.textContent, 'Cancelando tu cita…');

    profile.window.listeners.get('pageshow')({ persisted: true });

    assert.equal(profile.cancelSubmit.disabled, false);
    assert.equal(profile.cancelForm.getAttribute('aria-busy'), null);
    assert.equal(profile.cancelStatus.textContent, '');
});

test('validation errors reopen preferences and Escape remains available when cancellation is idle', () => {
    const { cancelDialog, preferencesDialog, remindersDialog } = createProfile({ openDialog: 'preferences-dialog' });
    const cancelEvent = { defaultPrevented: false, preventDefault() { this.defaultPrevented = true; } };

    assert.equal(preferencesDialog.open, true);
    assert.equal(preferencesDialog.showModalCalls, 1);
    assert.equal(remindersDialog.open, false);

    cancelDialog.listeners.get('cancel')(cancelEvent);

    assert.equal(cancelEvent.defaultPrevented, false);
});
