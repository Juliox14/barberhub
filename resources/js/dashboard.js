export function createDashboardRefresh({
    root,
    document,
    window,
    fetcher = window.fetch.bind(window),
    parseHTML = html => new window.DOMParser().parseFromString(html, 'text/html'),
}) {
    const state = { loading: false, status: '' };

    function setStatus(dashboardState, message) {
        dashboardState.status = message;
    }

    async function refresh() {
        const dashboardState = this;
        if (dashboardState.loading) {
            return false;
        }

        const currentRegion = root.querySelector('[data-dashboard-content]');
        const tenant = currentRegion?.dataset.tenant;
        const mode = currentRegion?.dataset.mode;
        if (!currentRegion || !tenant || !['business', 'personal'].includes(mode)) {
            setStatus(dashboardState, 'No se pudo actualizar. Se conserva el contenido actual. Reintenta.');

            return false;
        }

        const requestUrl = new URL(window.location.href);
        if (requestUrl.origin !== window.location.origin) {
            setStatus(dashboardState, 'No se pudo actualizar. Se conserva el contenido actual. Reintenta.');

            return false;
        }

        dashboardState.loading = true;
        root.setAttribute('aria-busy', 'true');

        try {
            const response = await fetcher(requestUrl.href, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'text/html' },
            });
            if (!response.ok || response.redirected) {
                throw new Error('dashboard-refresh-failed');
            }

            const responseUrl = response.url ? new URL(response.url, requestUrl) : requestUrl;
            if (responseUrl.origin !== requestUrl.origin || responseUrl.pathname !== requestUrl.pathname) {
                throw new Error('dashboard-refresh-scope-mismatch');
            }
            if (!response.headers?.get('content-type')?.toLowerCase().includes('text/html')) {
                throw new Error('dashboard-refresh-invalid-content-type');
            }

            const responseDocument = parseHTML(await response.text());
            const responseRegions = responseDocument.querySelectorAll('[data-dashboard-content]');
            if (responseRegions.length !== 1) {
                throw new Error('dashboard-refresh-region-missing');
            }

            const responseRegion = responseRegions[0];
            if (responseRegion.dataset.tenant !== tenant || responseRegion.dataset.mode !== mode) {
                throw new Error('dashboard-refresh-scope-mismatch');
            }

            const refreshedNodes = Array.from(responseRegion.childNodes, node => document.importNode(node, true));
            window.Alpine?.destroyTree?.(currentRegion);
            currentRegion.replaceChildren(...refreshedNodes);
            window.Alpine?.initTree?.(currentRegion);
            setStatus(dashboardState, 'Dashboard actualizado.');

            return true;
        } catch {
            setStatus(dashboardState, 'No se pudo actualizar. Se conserva el contenido actual. Reintenta.');

            return false;
        } finally {
            dashboardState.loading = false;
            root.setAttribute('aria-busy', 'false');
        }
    }

    state.refresh = refresh;

    return state;
}
