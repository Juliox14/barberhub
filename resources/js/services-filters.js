export function createServiceCatalog({
    root, document, window,
    fetcher = window.fetch.bind(window),
    parseHTML = html => new window.DOMParser().parseFromString(html, 'text/html'),
}) {
    const form = root.querySelector('form[role=search]');
    const filterNames = ['search', 'category', 'status'];
    const regionSelectors = ['[data-service-count]', '[data-service-results]', '[data-service-editors]'];
    let version = 0;
    let controller;
    let timer;

    function invalidate() {
        window.clearTimeout(timer);
        controller?.abort();
        return ++version;
    }

    function criteriaUrl(target = window.location.href) {
        const url = new URL(target, window.location.href);
        const current = new URL(window.location.href);
        if (url.origin !== current.origin || url.pathname !== current.pathname) {
            throw new Error('service-filter-scope-mismatch');
        }
        for (const name of filterNames) {
            const value = form.elements.namedItem(name).value.trim();
            if (value) url.searchParams.set(name, value);
            else url.searchParams.delete(name);
        }
        return url;
    }

    return {
        loading: false,
        error: '',
        hasFilters: filterNames.some(name => Boolean(form.elements.namedItem(name).value)),
        schedule() {
            invalidate();
            this.loading = true;
            this.error = '';
            this.hasFilters = filterNames.some(name => Boolean(form.elements.namedItem(name).value.trim()));
            timer = window.setTimeout(() => this.refresh(), 300);
        },
        async refresh(target) {
            const requestVersion = invalidate();
            controller = new window.AbortController();
            this.loading = true;
            this.error = '';
            this.hasFilters = filterNames.some(name => Boolean(form.elements.namedItem(name).value.trim()));
            try {
                const url = criteriaUrl(target);
                const response = await fetcher(url.href, {
                    method: 'GET', credentials: 'same-origin', cache: 'no-store',
                    headers: { Accept: 'text/html' }, signal: controller.signal,
                });
                if (!response.ok || response.redirected || !response.headers?.get('content-type')?.toLowerCase().includes('text/html')) {
                    throw new Error('service-filter-invalid-response');
                }
                const responseUrl = new URL(response.url || url.href, url);
                if (responseUrl.origin !== url.origin || responseUrl.pathname !== url.pathname) {
                    throw new Error('service-filter-scope-mismatch');
                }
                const incoming = parseHTML(await response.text()).querySelectorAll('[data-service-catalog]');
                if (requestVersion !== version) return false;
                if (incoming.length !== 1 || incoming[0].dataset.tenant !== root.dataset.tenant) {
                    throw new Error('service-filter-tenant-mismatch');
                }
                const replacements = regionSelectors.map(selector => {
                    const current = root.querySelector(selector);
                    const next = incoming[0].querySelectorAll(selector);
                    if (!current || next.length !== 1) throw new Error('service-filter-region-missing');
                    return [current, Array.from(next[0].childNodes, node => document.importNode(node, true))];
                });
                window.Alpine.mutateDom(() => {
                    for (const [current, nodes] of replacements) {
                        window.Alpine.destroyTree(current);
                        current.replaceChildren(...nodes);
                        window.Alpine.initTree(current);
                    }
                });
                window.history.replaceState(window.history.state, '', url.href);
                return true;
            } catch {
                if (requestVersion === version) {
                    this.error = 'No se pudo actualizar el catálogo. Se conservan los resultados anteriores.';
                }
                return false;
            } finally {
                if (requestVersion === version) this.loading = false;
            }
        },
        clearFilters() {
            for (const name of filterNames) form.elements.namedItem(name).value = '';
            return this.refresh();
        },
        followSort(event) {
            const link = event.target.closest('[data-service-sort] a');
            if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            return this.refresh(link.href);
        },
        destroy() { invalidate(); },
    };
}
