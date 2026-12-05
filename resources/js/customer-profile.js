const root = document.querySelector('[data-customer-profile]');

if (root) {
    root.querySelectorAll('[data-dialog-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const dialog = root.querySelector(`#${CSS.escape(trigger.dataset.dialogOpen)}`);
            if (dialog instanceof HTMLDialogElement && !dialog.open) {
                dialog.showModal();
            }
        });
    });

    const cancelForms = root.querySelectorAll('[data-upcoming-cancel-form]');
    const cancelRequestIds = new WeakMap();
    const setCancelPending = (form, isPending) => {
        const submit = form.querySelector('[data-cancel-submit]');
        const status = form.querySelector('[data-cancel-status]');
        if (isPending) {
            form.dataset.cancelPending = 'true';
            form.setAttribute('aria-busy', 'true');
            if (submit) {
                submit.disabled = true;
            }
            if (status) {
                status.textContent = 'Cancelando tu cita…';
            }
            return;
        }

        delete form.dataset.cancelPending;
        form.removeAttribute('aria-busy');
        if (submit) {
            submit.disabled = false;
        }
    };
    const cancelErrorMessage = async (response) => {
        if (response.status === 403) {
            return 'No se pudo validar el enlace. Actualiza tu perfil para generar una solicitud nueva.';
        }
        if (response.status === 404) {
            return 'La cita ya no está disponible para cambios. Puede haber pasado el límite de 12 horas o la barbería desactivó la gestión. Actualiza el perfil antes de intentarlo.';
        }
        if (response.status === 419) {
            return 'Tu sesión de seguridad venció. Actualiza el perfil para cargar un token nuevo e inténtalo otra vez.';
        }
        if (response.status === 422) {
            try {
                const body = await response.json();
                const validationMessage = Object.values(body.errors ?? {}).flat().find((message) => typeof message === 'string');
                if (validationMessage) {
                    return validationMessage;
                }
                if (typeof body.message === 'string') {
                    return body.message;
                }
            } catch {
                // Use the safe recovery message when the response is not JSON.
            }
            return 'No se pudo validar la cancelación. Revisa la cita y vuelve a intentarlo.';
        }

        return 'No pudimos confirmar la cancelación. Actualiza tu perfil para verificar el estado antes de reintentar.';
    };

    const isCancelDialogBusy = (dialog) => dialog.querySelector('[data-upcoming-cancel-form]')?.dataset.cancelPending === 'true';
    root.querySelectorAll('[data-profile-dialog]').forEach((dialog) => {
        dialog.querySelectorAll('[data-dialog-close]').forEach((button) => {
            button.addEventListener('click', () => {
                if (!isCancelDialogBusy(dialog)) {
                    dialog.close();
                }
            });
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog && !isCancelDialogBusy(dialog)) {
                dialog.close();
            }
        });
        dialog.addEventListener('cancel', (event) => {
            if (isCancelDialogBusy(dialog)) {
                event.preventDefault();
            }
        });
    });

    cancelForms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            if (form.dataset.cancelPending === 'true') {
                event.preventDefault();
                return;
            }

            if (typeof window.fetch !== 'function') {
                setCancelPending(form, true);
                return;
            }

            const action = new URL(form.action, window.location.href);
            if (action.origin !== window.location.origin) {
                return;
            }

            event.preventDefault();
            setCancelPending(form, true);
            const requestId = (cancelRequestIds.get(form) ?? 0) + 1;
            cancelRequestIds.set(form, requestId);

            try {
                const response = await window.fetch(action.href, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (cancelRequestIds.get(form) !== requestId) {
                    return;
                }

                const destination = new URL(response.url, window.location.href);
                const successfulManagementRedirect = response.ok
                    && response.redirected
                    && destination.origin === window.location.origin
                    && /\/appointments\/\d+\/manage$/.test(destination.pathname);
                if (successfulManagementRedirect) {
                    window.location.assign(root.dataset.profileUrl);
                    return;
                }

                throw new Error(await cancelErrorMessage(response));
            } catch (error) {
                if (cancelRequestIds.get(form) !== requestId) {
                    return;
                }

                setCancelPending(form, false);
                const status = form.querySelector('[data-cancel-status]');
                if (status) {
                    status.textContent = error instanceof Error
                        ? error.message
                        : 'No pudimos confirmar la cancelación. Actualiza tu perfil para verificar el estado antes de reintentar.';
                }
            }
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        cancelForms.forEach((form) => {
            cancelRequestIds.set(form, (cancelRequestIds.get(form) ?? 0) + 1);
            setCancelPending(form, false);
            const status = form.querySelector('[data-cancel-status]');
            if (status) {
                status.textContent = '';
            }
        });
    });

    const dialogToOpen = root.dataset.openDialog;
    const invalidDialog = dialogToOpen ? root.querySelector(`#${CSS.escape(dialogToOpen)}`) : null;
    if (invalidDialog instanceof HTMLDialogElement) {
        invalidDialog.showModal();
    }
}
