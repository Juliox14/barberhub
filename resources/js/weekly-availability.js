const clone = value => JSON.parse(JSON.stringify(value));
const minutes = value => {
    if (!/^\d{2}:\d{2}$/.test(value ?? '')) return NaN;
    const [hours, mins] = value.split(':').map(Number);
    return hours < 24 && mins < 60 ? hours * 60 + mins : NaN;
};

export function createWeeklyAvailability(initial, endpoint) {
    return {
        ...clone(initial),
        baseline: clone(initial.barbers),
        endpoint,
        transport: (...args) => fetch(...args),
        editingBarber: null,
        targets: [],
        draft: { status: 'available', starts_at: '', ends_at: '' },
        editorError: '',
        message: '',
        error: '',
        conflicts: [],
        confirmation: null,
        saving: false,
        stale: false,
        copyFrom: '',
        copyTo: [],
        get rows() { return this.barbers.flatMap(barber => barber.days); },
        get pending() { return this.rows.filter(row => row.status === 'pending').length; },
        get invalid() { return this.rows.filter(row => row.status === 'available' && !this.valid(row)).length; },
        get changedCount() { return this.rows.filter(row => this.isChanged(row)).length; },
        get dirty() { return this.changedCount > 0; },
        get canSave() { return this.dirty && !this.pending && !this.invalid && !this.saving && !this.stale; },
        get totalHours() { return this.barbers.reduce((total, barber) => total + Number(this.hours(barber)), 0).toLocaleString('es', { maximumFractionDigits: 2 }); },
        cell(barberId, weekday) { return this.barbers.find(barber => barber.id === Number(barberId))?.days.find(day => day.weekday === Number(weekday)); },
        day(weekday) { return this.days.find(day => day.weekday === Number(weekday)); },
        isChanged(row) {
            const before = this.baseline.find(barber => barber.id === row.barber_id)?.days.find(day => day.weekday === row.weekday);
            return JSON.stringify(before) !== JSON.stringify(row);
        },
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
        label(row) {
            if (row.status === 'pending') return 'Sin configurar';
            if (row.status === 'off') return 'Día libre';
            return `${row.starts_at} – ${row.ends_at}`;
        },
        changed() { this.confirmation = null; this.conflicts = []; this.error = ''; this.message = ''; },
        openEditor(barberId, weekday) {
            this.editingBarber = this.barbers.find(barber => barber.id === Number(barberId));
            this.targets = [Number(weekday)];
            const row = this.cell(barberId, weekday);
            this.draft = { status: row.status === 'off' ? 'off' : 'available', starts_at: row.starts_at || this.day(weekday).opens_at, ends_at: row.ends_at || this.day(weekday).closes_at };
            this.editorError = '';
        },
        applyDraft() {
            if (!this.targets.length) { this.editorError = 'Selecciona al menos un día.'; return false; }
            const rows = this.targets.map(weekday => ({ ...this.cell(this.editingBarber.id, weekday), ...this.draft }));
            if (rows.some(row => !this.valid(row))) { this.editorError = 'El horario debe respetar la apertura de todos los días seleccionados.'; return false; }
            this.changed();
            rows.forEach(row => Object.assign(this.cell(row.barber_id, row.weekday), row.status === 'off' ? { status: 'off' } : this.draft));
            this.editorError = '';
            return true;
        },
        applyOpening(barberId = null) {
            this.changed();
            this.rows.filter(row => barberId === null || row.barber_id === Number(barberId)).forEach(row => {
                const day = this.day(row.weekday);
                Object.assign(row, { status: 'available', starts_at: day.opens_at, ends_at: day.closes_at });
            });
        },
        copyWeek() {
            const source = this.barbers.find(barber => barber.id === Number(this.copyFrom));
            if (!source || !this.copyTo.length) { this.error = 'Selecciona un barbero de origen y al menos un destino.'; return false; }
            if (source.days.some(row => row.status === 'pending' || !this.valid(row))) { this.error = 'Completa el horario del barbero de origen antes de copiarlo.'; return false; }
            this.changed();
            this.barbers.filter(barber => this.copyTo.map(Number).includes(barber.id) && barber.id !== source.id).forEach(barber => {
                barber.days.forEach(row => {
                    const original = source.days.find(day => day.weekday === row.weekday);
                    Object.assign(row, { status: original.status, starts_at: original.starts_at, ends_at: original.ends_at });
                });
            });
            return true;
        },
        async save(confirm = false) {
            if (!this.canSave || (confirm && !this.confirmation)) return;
            this.saving = true;
            this.error = '';
            this.message = '';
            try {
                const response = await this.transport(this.endpoint, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': globalThis.document?.querySelector('meta[name="csrf-token"]')?.content ?? '' },
                    body: JSON.stringify({ rows: this.rows, version: this.version, ...(confirm ? { confirmation: this.confirmation } : {}) }),
                });
                const data = await response.json();
                if (response.status === 409 && data.conflicts) {
                    this.conflicts = data.conflicts;
                    this.confirmation = data.confirmation;
                    this.$dispatch?.('form-slide-over-open', { id: 'availability-conflicts' });
                } else if (!response.ok) {
                    this.error = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'No se pudo guardar. Intenta nuevamente.');
                    this.stale = Boolean(data.stale);
                } else {
                    this.barbers = data.weekly.barbers;
                    this.days = data.weekly.days;
                    this.version = data.weekly.version;
                    this.baseline = clone(this.barbers);
                    this.conflicts = [];
                    this.confirmation = null;
                    this.message = data.message;
                    this.$dispatch?.('form-slide-over-close', { id: 'availability-conflicts' });
                }
            } catch {
                this.error = 'No se pudo conectar. Tus cambios siguen aquí; intenta guardar nuevamente.';
            } finally { this.saving = false; }
        },
    };
}
