// State for the proker detail screen: jobdesc targets per division and the weekly meeting schedule.
import { addDays, fmtLong, fmtShort, targetLabel } from './dates.js';

const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const WEEK = [1, 2, 3, 4, 5, 6, 0]; // Senin first

export default (proker, { today = new Date().toLocaleDateString('en-CA'), canEdit = true, members = [] } = {}) => ({
    proker,
    today,
    canEdit,
    members,
    weekdays: WEEK.map((day) => ({ day, name: DAYS[day] })),
    divisions: proker.divisions.map((d) => ({ 
        ...d, 
        assignments: d.assignments || [],
        jobdescs: (d.jobdescs || []).map((j) => ({ ...j })) 
    })),
    rapat: (proker.meetings || []).map((r) => ({ ...r, time: r.starts_at?.slice(0, 5) })),
    jobdescDraft: Object.fromEntries(proker.divisions.map((d) => [d.name, { title: '', h: 7 }])),
    jobdescError: {},
    rapatDraft: { scope: 'pleno', day: '1', time: '19:00', place: '' },
    rapatError: '',
    addKoor: '',
    addMember: '',
    saving: false,
    savedAt: null,

    async api(path, { method = 'POST', body = null } = {}) {
        this.saving = true;
        try {
            const res = await fetch(`/proker/${this.proker.id}${path}`, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: body ? JSON.stringify(body) : null,
            });
            if (!res.ok) throw await res.json();
            this.savedAt = new Date();
            return await res.json();
        } catch (e) {
            alert(e.message || 'Gagal menyimpan.');
            throw e;
        } finally {
            this.saving = false;
        }
    },

    targetDate(h) {
        return this.proker.starts_on && Number.isInteger(h) ? fmtShort(addDays(this.proker.starts_on.slice(0, 10), -h)) : '';
    },
    dateFor(h) {
        return addDays(this.proker.starts_on.slice(0, 10), -h);
    },
    status(j) {
        if (j.done) return 'Selesai';
        return this.dateFor(j.days_before) < this.today ? 'Terlambat' : 'Belum';
    },
    progress(div) {
        const done = div.jobdescs.filter((j) => j.done).length;
        const total = div.jobdescs.length;
        return { done, total, pct: total ? Math.round((done / total) * 100) : 0 };
    },
    get totals() {
        const all = this.divisions.flatMap((d) => d.jobdescs);
        return {
            done: all.filter((j) => j.done).length,
            total: all.length,
            overdue: all.filter((j) => this.status(j) === 'Terlambat').length,
            koor: this.divisions.reduce((n, d) => n + d.assignments.filter(a => a.role === 'koordinator').length, 0),
            anggota: this.divisions.reduce((n, d) => n + d.assignments.filter(a => a.role === 'member').length, 0),
        };
    },
    get daysLeft() {
        return Math.round((new Date(`${this.proker.starts_on.slice(0, 10)}T00:00:00`) - new Date(`${this.today}T00:00:00`)) / 86400000);
    },

    async addJobdesc(div) {
        const draft = this.jobdescDraft[div.name];
        if (!draft.title.trim()) return;
        const data = await this.api(`/division/${div.id}/jobdesc`, { body: { title: draft.title, days_before: draft.h } });
        div.jobdescs.push(data);
        div.jobdescs.sort((a, b) => b.days_before - a.days_before);
        draft.title = '';
    },
    async toggleJobdesc(j) {
        await this.api(`/jobdesc/${j.id}`, { body: { done: j.done } });
    },
    async removeJobdesc(div, id) {
        await this.api(`/jobdesc/${id}`, { method: 'DELETE' });
        div.jobdescs = div.jobdescs.filter((j) => j.id !== id);
    },

    scopeLabel(scope) {
        if (scope === 'pleno') return 'Rapat Pleno (semua panitia)';
        if (scope === 'koor') return 'Rapat Koordinator dan HOD/PJ';
        const d = this.divisions.find(d => d.id == scope || `div:${d.name}` === scope);
        return d ? `Rapat divisi ${d.name}` : scope;
    },
    async addRapat() {
        const d = this.rapatDraft;
        const body = { 
            scope: d.scope.startsWith('div:') ? 'division' : d.scope,
            proker_division_id: d.scope.startsWith('div:') ? d.scope.split(':')[1] : null,
            weekday: Number(d.day),
            starts_at: d.time,
            place: d.place.trim()
        };
        const data = await this.api('/meeting', { body });
        this.rapat.push({ ...data, time: data.starts_at.slice(0, 5) });
        this.rapat.sort((a, b) => WEEK.indexOf(a.weekday) - WEEK.indexOf(b.weekday) || a.time.localeCompare(b.time));
    },
    async removeRapat(id) {
        await this.api(`/meeting/${id}`, { method: 'DELETE' });
        this.rapat = this.rapat.filter((r) => r.id !== id);
    },
    get meetings() {
        const out = [];
        const hariH = new Date(`${this.proker.starts_on.slice(0, 10)}T00:00:00`);
        const today = new Date(`${this.today}T00:00:00`);
        for (let d = new Date(today); d <= hariH; d = addDays(d.toISOString().slice(0, 10), 1)) {
            const day = d.getDay();
            for (const r of this.rapat) if (r.weekday === day) out.push({ date: d.toISOString().slice(0, 10), ...r });
        }
        return out.sort((a, b) => a.date.localeCompare(b.date) || a.time.localeCompare(b.time));
    },
    dayName(day) {
        return DAYS[day];
    },
    async saveAssignments(div) {
        await this.api('/assignments', {
            body: {
                division_id: div.id,
                assignments: div.assignments.map(a => ({ membership_id: a.membership_id, role: a.role }))
            }
        });
        window.location.reload();
    },
    addAssignment(div, role, membershipId) {
        if (!membershipId) return;
        const person = this.members.find(m => m.id == membershipId);
        if (!person) return;
        if (div.assignments.find(a => a.membership_id == membershipId && a.role === role)) return;
        div.assignments.push({ id: 'new-' + Date.now(), membership_id: membershipId, role, membership: { user: { name: person.name } } });
    },
    removeAssignment(div, id) {
        div.assignments = div.assignments.filter(a => a.id !== id);
    }
});