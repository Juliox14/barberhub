const clone = value => JSON.parse(JSON.stringify(value));
const minutes = value => {
    if (!/^\d{2}:\d{2}$/.test(value ?? '')) return NaN;
    const [hours, mins] = value.split(':').map(Number);
    return hours < 24 && mins < 60 ? hours * 60 + mins : NaN;
};

export function createWeeklyAvailability(initial, endpoint) {
    return {
        ...clone(initial),
        endpoint,
        transport: (...args) => fetch(...args),
        editingBarber: null,
        targets: [],
        draft: { status: 'available', starts_at: '', ends_at: '' },
        useOpeningHours: false,
        draftRows: null,
        editorError: '',
        message: '',
        error: '',
        conflicts: [],
        confirmation: null,
        saving: false,
        stale: false,
        copyFrom: '',
        copyTo: [],
        copyWarning: '',
        get rows() { return this.barbers.flatMap(barber => barber.days); },
        get totalHours() { return this.barbers.reduce((total, barber) => total + Number(this.hours(barber)), 0).toLocaleString('es', { maximumFractionDigits: 2 }); },
        cell(barberId, weekday) { return this.barbers.find(barber => barber.id === Number(barberId))?.days.find(day => day.weekday === Number(weekday)); },
        day(weekday) { return this.days.find(day => day.weekday === Number(weekday)); },
        valid(row) {
            if (row.status === 'off') return true;
            const day = this.day(row.weekday);
            return row.status === 'available' && day && Number.isFinite(minutes(row.starts_at)) && Number.isFinite(minutes(row.ends_at))
                && minutes(row.starts_at) >= minutes(day.opens_at) && minutes(row.ends_at) <= minutes(day.closes_at)
                && minutes(row.starts_at) < minutes(row.ends_at);
        },
        hours(barber) {
            const total = barber.days.reduce((sum, day) => sum + (day.status === 'available' && this.valid(day) ? minutes(day.ends_at) - minutes(day.starts_at) : 0), 0);
            return String(Math.round(total / 60 * 100) / 100);
        },
        workdays(barber) { return barber.days.filter(day => day.status === 'available').length; },
        coverage(weekday) {
            const available = this.barbers.map(barber => this.cell(barber.id, weekday)).filter(row => row?.status === 'available' && this.valid(row));
            const total = available.reduce((sum, row) => sum + minutes(row.ends_at) - minutes(row.starts_at), 0);
            return { barbers: available.length, hours: String(Math.round(total / 60 * 100) / 100) };
        },
        label(row) {
            if (row.status === 'pending') return 'Sin configurar';
            if (row.status === 'off') return 'Día libre';
            return `${row.starts_at} – ${row.ends_at}`;
        },
        clearFeedback() { this.confirmation = null; this.conflicts = []; this.error = ''; this.message = ''; },
        openEditor(barberId, weekday = null, action = 'edit') {
            this.editingBarber = this.barbers.find(barber => barber.id === Number(barberId));
            this.targets = weekday === null
                ? (action === 'edit' ? this.editingBarber.days.filter(day => day.status !== 'pending').map(day => day.weekday) : this.days.map(day => day.weekday))
                : [Number(weekday)];
            if (!this.targets.length) this.targets = this.days.map(day => day.weekday);
            this.draftRows = weekday === null && action === 'edit'
                ? Object.fromEntries(this.editingBarber.days.filter(day => day.status !== 'pending').map(day => [day.weekday, { status: day.status, starts_at: day.starts_at, ends_at: day.ends_at }]))
                : null;
            const row = weekday === null ? this.cell(barberId, this.targets[0]) : this.cell(barberId, weekday);
            this.draft = { status: action === 'off' || (weekday !== null && row?.status === 'off') ? 'off' : 'available', starts_at: row?.starts_at || this.day(this.targets[0])?.opens_at || '', ends_at: row?.ends_at || this.day(this.targets[0])?.closes_at || '' };
            this.useOpeningHours = false;
            if (action === 'opening') this.useSelectedOpeningHours();
            this.copyWarning = '';
            this.editorError = '';
            this.clearFeedback();
        },
        positionMenu(trigger) {
            const bounds = trigger.getBoundingClientRect();
            const menu = trigger.parentElement.nextElementSibling;
            const width = Math.min(224, window.innerWidth - 32);
            Object.assign(menu.style, {
                position: 'fixed', width: `${width}px`, right: 'auto',
                left: `${Math.max(16, Math.min(bounds.right - width, window.innerWidth - width - 16))}px`,
                top: `${Math.max(8, Math.min(bounds.bottom + 8, window.innerHeight - 224))}px`, marginTop: '0',
            });
        },
        toggleDay(weekday, checked) {
            const selected = new Set(this.targets);
            if (checked) selected.add(Number(weekday)); else selected.delete(Number(weekday));
            this.targets = this.days.map(day => day.weekday).filter(day => selected.has(day));
        },
        selectAllDays() {
            const selected = this.targets.length === this.days.length;
            this.targets = selected ? [] : this.days.map(day => day.weekday);
        },
        useSelectedOpeningHours() {
            const firstDay = this.day(this.targets[0]);
            this.draftRows = null;
            this.useOpeningHours = true;
            this.draft = { status: 'available', starts_at: firstDay?.opens_at ?? '', ends_at: firstDay?.closes_at ?? '' };
        },
        copyableDays() {
            return this.barbers.find(barber => barber.id === Number(this.copyFrom))?.days.filter(row => row.status !== 'pending') ?? [];
        },
        copyPendingCount() {
            return this.barbers.find(barber => barber.id === Number(this.copyFrom))?.days.filter(row => row.status === 'pending').length ?? 0;
        },
        selectedRows() {
            if (!this.editingBarber) return [];
            return this.targets.map(weekday => {
                const row = this.cell(this.editingBarber.id, weekday);
                const opening = this.day(weekday);
                const copied = this.draftRows?.[weekday];
                return { ...row, status: copied?.status ?? this.draft.status, starts_at: copied?.starts_at ?? (this.useOpeningHours ? opening.opens_at : this.draft.starts_at), ends_at: copied?.ends_at ?? (this.useOpeningHours ? opening.closes_at : this.draft.ends_at) };
            });
        },
        applyDraft() {
            const rows = this.selectedRows();
            if (!rows.length) { this.editorError = 'Selecciona al menos un día.'; return false; }
            if (rows.some(row => !this.valid(row))) { this.editorError = 'El horario debe respetar la apertura de todos los días seleccionados.'; return false; }
            this.editorError = '';
            return true;
        },
        copyWeek() {
            const source = this.barbers.find(barber => barber.id === Number(this.copyFrom));
            const destination = this.barbers.find(barber => barber.id === Number(this.copyTo[0]));
            if (!source || !destination || source.id === destination.id) { this.error = 'Selecciona un barbero de origen y un destino diferente.'; return false; }
            const configured = source.days.filter(row => row.status !== 'pending');
            if (!configured.length) { this.error = 'El barbero de origen no tiene días configurados para copiar.'; return false; }
            this.clearFeedback();
            this.editingBarber = destination;
            this.targets = configured.map(row => row.weekday);
            this.draft = { status: configured[0].status, starts_at: configured[0].starts_at, ends_at: configured[0].ends_at };
            this.draftRows = Object.fromEntries(configured.map(row => [row.weekday, { status: row.status, starts_at: row.starts_at, ends_at: row.ends_at }]));
            this.useOpeningHours = false;
            this.copyWarning = configured.length < source.days.length ? `Se omitieron los días sin configurar de ${source.name}.` : '';
            this.editorError = '';
            this.error = '';
            this.$dispatch?.('form-slide-over-close', { id: 'availability-copy' });
            this.$nextTick?.(() => this.$dispatch?.('form-slide-over-open', { id: 'availability-editor' }));
            return true;
        },
        async saveSelected(confirm = false) {
            if (this.saving || this.stale || (confirm && !this.confirmation)) return false;
            if (!this.applyDraft()) return false;
            const rows = this.selectedRows();
            this.saving = true;
            this.error = '';
            try {
                const response = await this.transport(this.endpoint, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': globalThis.document?.querySelector('meta[name="csrf-token"]')?.content ?? '' },
                    body: JSON.stringify({ rows, version: this.version, ...(confirm ? { confirmation: this.confirmation } : {}) }),
                });
                const data = await response.json();
                if (response.status === 409 && data.conflicts) {
                    this.conflicts = data.conflicts;
                    this.confirmation = data.confirmation;
                    return false;
                }
                if (!response.ok) {
                    this.error = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'No se pudo guardar. Intenta nuevamente.');
                    this.editorError = this.error;
                    this.stale = Boolean(data.stale);
                    return false;
                }
                this.barbers = data.weekly.barbers;
                this.days = data.weekly.days;
                this.version = data.weekly.version;
                this.conflicts = [];
                this.confirmation = null;
                this.message = data.message;
                this.editorError = '';
                this.$dispatch?.('form-slide-over-close', { id: 'availability-editor' });
                return true;
            } catch {
                this.error = 'No se pudo conectar. Tus cambios siguen aquí; intenta guardar nuevamente.';
                this.editorError = this.error;
                return false;
            } finally { this.saving = false; }
        },
        async save(confirm = false) {
            return this.saveSelected(confirm);
        },
    };
}
