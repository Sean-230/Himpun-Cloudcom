// Run with: node --test "tests/js/*.test.mjs"
import test, { beforeEach } from 'node:test';
import assert from 'node:assert/strict';
import prokerDetail from '../../resources/js/proker-detail.js';

// The browser is replaced by stubs: fetch records each call and answers like the server (echoes the body with an id).
const calls = [];
const alerts = [];
let failWith = null; // set to an error body to make the next request fail
globalThis.alert = (msg) => alerts.push(msg);
globalThis.document = { querySelector: () => ({ content: 'csrf-token' }) };
globalThis.fetch = async (url, { method, body }) => {
    const sent = body ? JSON.parse(body) : null;
    calls.push({ url, method, body: sent });
    if (failWith) return { ok: false, json: async () => failWith };
    return { ok: true, json: async () => ({ id: 100 + calls.length, done: false, ...sent }) };
};
beforeEach(() => {
    calls.length = 0;
    alerts.length = 0;
    failWith = null;
});

// Hari-H is Saturday 2026-12-12; "today" is fixed so the dates do not drift.
const TODAY = '2026-11-12'; // a Thursday
// Dates come from the server as full timestamps, so the fixture uses that format too.
const proker = () => ({
    id: 7,
    name: 'Techfest',
    starts_on: '2026-12-12T00:00:00.000000Z',
    location: 'Auditorium UC',
    divisions: [
        {
            id: 1,
            name: 'Event',
            assignments: [
                { id: 1, membership_id: 11, role: 'koordinator', membership: { user: { name: 'Felicia' } } },
                { id: 2, membership_id: 12, role: 'member', membership: { user: { name: 'A' } } },
                { id: 3, membership_id: 13, role: 'member', membership: { user: { name: 'B' } } },
            ],
            jobdescs: [
                { id: 1, title: 'Master rundown', days_before: 30, done: true },
                { id: 2, title: 'Gladi bersih', days_before: 3, done: false },
                { id: 3, title: 'Brief talent', days_before: 40, done: false },
            ],
        },
        { id: 2, name: 'Tech', assignments: [], jobdescs: [] },
    ],
    meetings: [{ id: 1, scope: 'pleno', proker_division_id: null, weekday: 4, starts_at: '19:00:00', place: 'Zoom' }],
});
const make = () => prokerDetail(proker(), { today: TODAY });

test('the days left count down to Hari-H', () => {
    assert.equal(make().daysLeft, 30);
    assert.equal(prokerDetail({ ...proker(), starts_on: '2026-11-10T00:00:00.000000Z' }, { today: TODAY }).daysLeft, -2);
});

test('a jobdesc target counts back from Hari-H', () => {
    const f = make();
    assert.equal(f.dateFor(30), '2026-11-12');
    assert.equal(f.dateFor(0), '2026-12-12');
    assert.equal(f.dateFor(-2), '2026-12-14');
});

test('status: done, overdue or still to do', () => {
    const [done, soon, overdue] = make().divisions[0].jobdescs;
    const f = make();
    assert.equal(f.status(done), 'Selesai');
    assert.equal(f.status(soon), 'Belum');
    assert.equal(f.status(overdue), 'Terlambat'); // H-40 was 2026-11-02, before today
});

test('a target that falls on today is not overdue yet', () => {
    const f = make();
    assert.equal(f.status({ days_before: 30, done: false }), 'Belum');
});

test('progress per division and in total', () => {
    const f = make();
    assert.deepEqual(f.progress(f.divisions[0]), { done: 1, total: 3, pct: 33 });
    assert.deepEqual(f.progress(f.divisions[1]), { done: 0, total: 0, pct: 0 });
    assert.deepEqual(f.totals, { done: 1, total: 3, overdue: 1, koor: 1, anggota: 2 });
});

test('ticking a jobdesc moves the progress', async () => {
    const f = make();
    const j = f.divisions[0].jobdescs[1];
    j.done = true;
    await f.toggleJobdesc(j);
    assert.equal(f.totals.done, 2);
    assert.deepEqual(calls[0], { url: '/proker/7/jobdesc/2', method: 'POST', body: { done: true } });
});

test('a failed save puts the checkbox back and shows the error', async () => {
    const f = make();
    const j = f.divisions[0].jobdescs[1];
    failWith = { message: 'Server sibuk' };
    j.done = true;
    await f.toggleJobdesc(j);
    assert.equal(j.done, false);
    assert.equal(f.totals.done, 1);
    assert.deepEqual(alerts, ['Server sibuk']);
});

test('adding a jobdesc needs a title and a whole-number target, and keeps earliest target first', async () => {
    const f = make();
    const event = f.divisions[0];
    await f.addJobdesc(event);
    assert.match(f.jobdescError.Event, /Tulis dulu/);
    f.jobdescDraft.Event.title = 'Cek sound';
    f.jobdescDraft.Event.h = '';
    await f.addJobdesc(event);
    assert.match(f.jobdescError.Event, /angka/);
    assert.equal(calls.length, 0);
    f.jobdescDraft.Event.h = 35;
    await f.addJobdesc(event);
    assert.equal(f.jobdescError.Event, '');
    assert.deepEqual(calls[0], { url: '/proker/7/division/1/jobdesc', method: 'POST', body: { title: 'Cek sound', days_before: 35 } });
    assert.deepEqual(event.jobdescs.map((j) => j.days_before), [40, 35, 30, 3]);
    assert.equal(f.jobdescDraft.Event.title, '');
});

test('a failed add keeps the draft so it can be retried', async () => {
    const f = make();
    const event = f.divisions[0];
    f.jobdescDraft.Event.title = 'Cek sound';
    failWith = { message: 'Gagal' };
    await f.addJobdesc(event);
    assert.equal(event.jobdescs.length, 3);
    assert.equal(f.jobdescDraft.Event.title, 'Cek sound');
});

test('a jobdesc can be removed', async () => {
    const f = make();
    const event = f.divisions[0];
    await f.removeJobdesc(event, event.jobdescs[0].id);
    assert.equal(event.jobdescs.length, 2);
    assert.deepEqual(calls[0], { url: '/proker/7/jobdesc/1', method: 'DELETE', body: null });
});

test('a failed removal keeps the jobdesc', async () => {
    const f = make();
    const event = f.divisions[0];
    failWith = { message: 'Gagal' };
    await f.removeJobdesc(event, event.jobdescs[0].id);
    assert.equal(event.jobdescs.length, 3);
});

test('weekly meetings expand to every date until Hari-H', () => {
    const f = make();
    // Thursdays from 2026-11-12 to 2026-12-12: Nov 12, 19, 26, Dec 3, 10
    assert.deepEqual(f.meetings.map((m) => m.date), ['2026-11-12', '2026-11-19', '2026-11-26', '2026-12-03', '2026-12-10']);
});

test('several schedules interleave by date and time', async () => {
    const f = make();
    f.rapatDraft = { scope: 'koor', day: '1', time: '20:00', place: '' }; // Mondays
    await f.addRapat();
    const dates = f.meetings.map((m) => `${m.date} ${m.scope}`);
    assert.equal(dates[0], '2026-11-12 pleno');
    assert.equal(dates[1], '2026-11-16 koor');
    assert.equal(f.meetings.length, 5 + 4);
});

test('a meeting on Hari-H itself is included, none after it', async () => {
    const f = make();
    f.rapatDraft = { scope: 'pleno', day: '6', time: '08:00', place: '' }; // Saturday = Hari-H
    await f.addRapat();
    const last = f.meetings.at(-1);
    assert.equal(last.date, '2026-12-12');
    assert.ok(f.meetings.every((m) => m.date <= '2026-12-12'));
});

test('no meetings once Hari-H has passed', () => {
    const f = prokerDetail({ ...proker(), starts_on: '2026-11-01T00:00:00.000000Z' }, { today: TODAY });
    assert.deepEqual(f.meetings, []);
});

test('the same schedule cannot be added twice, and a time is required', async () => {
    const f = make();
    f.rapatDraft = { scope: 'pleno', day: '4', time: '19:00', place: '' };
    await f.addRapat();
    assert.match(f.rapatError, /sudah ada/);
    assert.equal(f.rapat.length, 1);
    f.rapatDraft.time = '';
    await f.addRapat();
    assert.match(f.rapatError, /Jam rapat wajib/);
    assert.equal(calls.length, 0);
});

test('a division meeting is labelled with its division', async () => {
    const f = make();
    assert.equal(f.scopeLabel('div:Tech'), 'Rapat divisi Tech');
    f.rapatDraft = { scope: 'div:Tech', day: '2', time: '18:00', place: 'Lab' };
    await f.addRapat();
    assert.equal(f.rapat.length, 2);
    assert.equal(f.rapatError, '');
    assert.deepEqual(calls[0].body, { scope: 'division', proker_division_id: 2, weekday: 2, starts_at: '18:00', place: 'Lab' });
    assert.equal(f.scopeLabel(f.rapat.find((r) => r.scope === 'div:Tech').scope), 'Rapat divisi Tech');
});

test('a division meeting loaded from the server is labelled with its division', () => {
    const data = proker();
    data.meetings.push({ id: 2, scope: 'division', proker_division_id: 2, weekday: 2, starts_at: '18:00:00', place: '' });
    const f = prokerDetail(data, { today: TODAY });
    assert.equal(f.rapat[1].scope, 'div:Tech');
    assert.equal(f.scopeLabel(f.rapat[1].scope), 'Rapat divisi Tech');
});

test('schedules are listed Monday first and can be removed', async () => {
    const f = make();
    f.rapatDraft = { scope: 'koor', day: '0', time: '10:00', place: '' }; // Sunday goes last
    await f.addRapat();
    f.rapatDraft = { scope: 'koor', day: '1', time: '20:00', place: '' };
    await f.addRapat();
    assert.deepEqual(f.rapat.map((r) => r.weekday), [1, 4, 0]);
    await f.removeRapat(f.rapat[0].id);
    assert.equal(f.rapat.length, 2);
});

test('without edit rights nothing can be changed', async () => {
    const f = prokerDetail(proker(), { today: TODAY, canEdit: false });
    const event = f.divisions[0];
    f.jobdescDraft.Event = { title: 'Baru', h: 5 };
    await f.addJobdesc(event);
    await f.removeJobdesc(event, event.jobdescs[0].id);
    await f.toggleJobdesc(event.jobdescs[1]);
    f.rapatDraft = { scope: 'koor', day: '1', time: '20:00', place: '' };
    await f.addRapat();
    await f.removeRapat(f.rapat[0].id);
    await f.saveAssignments(event);
    f.addAssignment(event, 'member', 11);
    f.removeAssignment(event, event.assignments[0].id);
    assert.equal(event.jobdescs.length, 3);
    assert.equal(f.rapat.length, 1);
    assert.equal(event.assignments.length, 3);
    assert.equal(calls.length, 0);
});
