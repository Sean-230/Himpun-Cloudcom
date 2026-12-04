// State for the proker detail screen: jobdesc targets per division and the weekly meeting schedule.
import { addDays, fmtLong, fmtShort, targetLabel } from './dates.js';

const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const WEEK = [1, 2, 3, 4, 5, 6, 0]; // Senin first

export default (proker, { today = new Date().toLocaleDateString('en-CA'), canEdit = true, canMeet = canEdit, members = [] } = {}) => ({
    proker,
    today,
    canEdit,
    canMeet,
    members,
    targetLabel,
    fmtShort,
    // The server sends starts_on as a full timestamp; the view passes it in raw.
    fmtLong: (iso) => fmtLong(iso.slice(0, 10)),
    weekdays: WEEK.map((day) => ({ day, name: DAYS[day] })),
    divisions: proker.divisions.map((d) => ({
        ...d,
        assignments: d.assignments || [],
        jobdescs: (d.jobdescs || []).map((j) => ({ ...j })),
    })),
    // Division meetings come from the server as scope 'division'; the UI uses the 'div:<name>' form.
    rapat: (proker.meetings || []).map((r) => ({
        ...r,
        scope: r.scope === 'division' ? `div:${proker.divisions.find((d) => d.id === r.proker_division_id)?.name ?? ''}` : r.scope,
        time: r.starts_at?.slice(0, 5),
    })),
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
    // Done, overdue (target date passed and not done) or still to do.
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
        if (!this.canEdit) return;
        const draft = this.jobdescDraft[div.name];
        const title = draft.title.trim();
        if (!title) {
            this.jobdescError[div.name] = 'Tulis dulu apa yang harus dikerjakan.';
            return;
        }
        if (!Number.isInteger(draft.h)) {
            this.jobdescError[div.name] = 'Target harus berupa angka (hari sebelum Hari-H).';
            return;
        }
        this.jobdescError[div.name] = '';
        try {
            const data = await this.api(`/division/${div.id}/jobdesc`, { body: { title, days_before: draft.h } });
            div.jobdescs.push(data);
            div.jobdescs.sort((a, b) => b.days_before - a.days_before); // earliest target first
            draft.title = '';
        } catch {
            // api() already alerted; keep the draft so the user can retry.
        }
    },
    async toggleJobdesc(j) {
        if (!this.canEdit) return;
        try {
            await this.api(`/jobdesc/${j.id}`, { body: { done: j.done } });
        } catch {
            j.done = !j.done; // save failed: put the checkbox back
        }
    },
    async removeJobdesc(div, id) {
        if (!this.canEdit) return;
        try {
            await this.api(`/jobdesc/${id}`, { method: 'DELETE' });
            div.jobdescs = div.jobdescs.filter((j) => j.id !== id);
        } catch {
            // api() already alerted; the row stays.
        }
    },

    scopeLabel(scope) {
        if (scope === 'pleno') return 'Rapat Pleno (semua panitia)';
        if (scope === 'koor') return 'Rapat Koordinator dan HOD';
        return `Rapat divisi ${scope.replace('div:', '')}`;
    },
    async addRapat() {
        if (!this.canMeet) return;
        const d = this.rapatDraft;
        const day = Number(d.day);
        if (!d.time) {
            this.rapatError = 'Jam rapat wajib diisi.';
            return;
        }
        if (this.rapat.some((r) => r.scope === d.scope && r.weekday === day && r.time === d.time)) {
            this.rapatError = 'Jadwal rapat yang sama sudah ada.';
            return;
        }
        this.rapatError = '';
        const division = this.divisions.find((x) => `div:${x.name}` === d.scope);
        const body = {
            scope: division ? 'division' : d.scope,
            proker_division_id: division ? division.id : null,
            weekday: day,
            starts_at: d.time,
            place: d.place.trim(),
        };
        try {
            const data = await this.api('/meeting', { body });
            this.rapat.push({ ...data, scope: d.scope, time: data.starts_at.slice(0, 5) });
            this.rapat.sort((a, b) => WEEK.indexOf(a.weekday) - WEEK.indexOf(b.weekday) || a.time.localeCompare(b.time));
        } catch {
            // api() already alerted; the schedule is not added.
        }
    },
    async removeRapat(id) {
        if (!this.canMeet) return;
        try {
            await this.api(`/meeting/${id}`, { method: 'DELETE' });
            this.rapat = this.rapat.filter((r) => r.id !== id);
        } catch {
            // api() already alerted; the schedule stays.
        }
    },
    // Every meeting date from today up to Hari-H, soonest first.
    get meetings() {
        const out = [];
        const hariH = this.proker.starts_on.slice(0, 10);
        // addDays() returns a YYYY-MM-DD string, so the loop stays in local dates (no toISOString, which shifts in UTC+7).
        for (let date = this.today; date <= hariH; date = addDays(date, 1)) {
            const day = new Date(`${date}T00:00:00`).getDay();
            for (const r of this.rapat) if (r.weekday === day) out.push({ date, ...r });
        }
        return out.sort((a, b) => a.date.localeCompare(b.date) || a.time.localeCompare(b.time));
    },
    dayName(day) {
        return DAYS[day];
    },
    async saveAssignments(div) {
        if (!this.canEdit) return;
        try {
            await this.api('/assignments', {
                body: {
                    division_id: div.id,
                    assignments: div.assignments.map(a => ({ membership_id: a.membership_id, role: a.role })),
                },
            });
            window.location.reload();
        } catch {
            // api() already alerted; keep the unsaved changes on screen.
        }
    },
    addAssignment(div, role, membershipId) {
        if (!this.canEdit || !membershipId) return;
        const person = this.members.find(m => m.id == membershipId);
        if (!person) return;
        if (div.assignments.find(a => a.membership_id == membershipId && a.role === role)) return;
        div.assignments.push({ id: 'new-' + Date.now(), membership_id: membershipId, role, membership: { user: { name: person.name } } });
    },
    removeAssignment(div, id) {
        if (!this.canEdit) return;
        div.assignments = div.assignments.filter(a => a.id !== id);
    },
});
