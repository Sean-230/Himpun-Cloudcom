<?php

namespace App\Http\Controllers;

use App\Enums\ProkerStatus;
use App\Models\Membership;
use App\Models\OprecApplicant;
use App\Models\OprecVacancy;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\Term;
use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Open recruitment. HOD runs it, a HOD Proker for their proker; members see open vacancies and apply. */
class OprecController extends Controller
{
    public function index()
    {
        $isHod = $this->role() === 'hod';
        $managed = ProkerAccess::hodProkerIds(Access::me());
        $canManage = fn (int $prokerId) => $isHod || $managed->contains($prokerId);
        $term = Term::where('is_active', true)->first();

        $vacancies = OprecVacancy::with(['proker', 'prokerDivision', 'applicants'])
            ->whereHas('proker', fn ($q) => $q->where('term_id', $term?->id))
            ->latest('id')
            ->get();

        // Members only see what they can still apply for, plus what they already applied to.
        if (! $isHod) {
            $vacancies = $vacancies->filter(fn ($v) => $canManage($v->proker_id) || $v->acceptsApplications() || $v->applicants->contains('user_id', Auth::id()))->values();
        }

        return view('oprec.index', [
            'vacancies' => $vacancies,
            'isHod' => $isHod,
            'canManage' => $canManage,
            'canCreate' => $isHod || $managed->isNotEmpty(),
            'divisions' => $this->openDivisions($term)->get()->filter(fn ($d) => $canManage($d->proker_id)),
        ]);
    }

    public function store(Request $request)
    {
        // Refuse people who run no proker before looking at their input.
        abort_unless($this->role() === 'hod' || ProkerAccess::hodProkerIds(Access::me())->isNotEmpty(), 403);
        $data = $this->validatedVacancy($request);
        $division = $this->openDivisions(Term::where('is_active', true)->first())->findOrFail($request->validate([
            'proker_division_id' => ['required', 'integer'],
        ])['proker_division_id']);
        $this->authorizeManage($division->proker);

        $vacancy = OprecVacancy::create($data + ['proker_id' => $division->proker_id, 'proker_division_id' => $division->id]);

        return redirect()->route('oprec.show', $vacancy)->with('success', 'Lowongan dibuat.');
    }

    public function show(OprecVacancy $vacancy)
    {
        $this->authorizeManage($vacancy->proker);
        $vacancy->load(['proker', 'prokerDivision', 'applicants.user']);
        $taken = $vacancy->proker->assignments()->pluck('membership_id');

        return view('oprec.show', [
            'vacancy' => $vacancy,
            'candidates' => Membership::with(['user', 'division'])
                ->where('term_id', $vacancy->proker->term_id)->where('status', 'active')
                ->whereNotIn('id', $taken)->whereHas('user', fn ($q) => $q->whereNull('deleted_at'))
                ->get()->sortBy(fn ($m) => $m->user->name),
        ]);
    }

    public function update(Request $request, OprecVacancy $vacancy)
    {
        $this->authorizeManage($vacancy->proker);
        $vacancy->update($this->validatedVacancy($request));

        return back()->with('success', 'Lowongan diperbarui.');
    }

    public function apply(Request $request, OprecVacancy $vacancy)
    {
        $this->role();
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:500']]);
        $membership = $this->membershipFor(Auth::id(), $vacancy);

        if (! $vacancy->acceptsApplications()) {
            throw ValidationException::withMessages(['apply' => 'Lowongan ini sudah tidak menerima lamaran.']);
        }
        if (! $membership || $this->inProker($vacancy, $membership)) {
            throw ValidationException::withMessages(['apply' => 'Kamu sudah ada di panitia proker ini, atau bukan anggota periode ini.']);
        }

        OprecApplicant::firstOrCreate(['oprec_vacancy_id' => $vacancy->id, 'user_id' => Auth::id()], ['notes' => $data['notes'] ?? null]);

        return back()->with('success', 'Lamaran terkirim.');
    }

    /** HOD adds a member without an application: same rules as accepting one. */
    public function addMember(Request $request, OprecVacancy $vacancy)
    {
        $this->authorizeManage($vacancy->proker);
        $data = $request->validate(['membership_id' => ['required', 'integer']]);
        $membership = Membership::where('term_id', $vacancy->proker->term_id)->where('status', 'active')->findOrFail($data['membership_id']);

        DB::transaction(function () use ($vacancy, $membership) {
            $applicant = OprecApplicant::firstOrCreate(['oprec_vacancy_id' => $vacancy->id, 'user_id' => $membership->user_id]);
            $this->induct($vacancy, $applicant);
        });

        return back()->with('success', 'Anggota ditambahkan ke panitia.');
    }

    public function decide(Request $request, OprecVacancy $vacancy, OprecApplicant $applicant)
    {
        $this->authorizeManage($vacancy->proker);
        abort_unless((int) $applicant->oprec_vacancy_id === $vacancy->id, 404);
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(OprecApplicant::STATUSES))]])['status'];

        if ($status === 'accepted') {
            DB::transaction(fn () => $this->induct($vacancy, $applicant));

            return back()->with('success', 'Pelamar diterima dan masuk panitia.');
        }

        // Taking someone out of a committee is done on the proker page, not by flipping this status.
        $membership = $this->membershipFor($applicant->user_id, $vacancy);
        if ($applicant->status === 'accepted' && $membership && $this->inProker($vacancy, $membership)) {
            throw ValidationException::withMessages(['status' => 'Orang ini sudah di panitia. Keluarkan dulu lewat halaman proker.']);
        }

        $applicant->update(['status' => $status]);

        return back()->with('success', 'Status pelamar diperbarui.');
    }

    /** Put an applicant in the vacancy's division as a committee member. */
    private function induct(OprecVacancy $vacancy, OprecApplicant $applicant): void
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['status' => $message]);
        $membership = $this->membershipFor($applicant->user_id, $vacancy);

        if (! $vacancy->proker_division_id) {
            $fail('Divisi lowongan ini sudah dihapus.');
        }
        if (! $membership) {
            $fail('Orang ini bukan anggota aktif di periode proker.');
        }
        if ($this->inProker($vacancy, $membership)) {
            $fail('Satu orang hanya boleh memegang satu peran di satu proker.');
        }
        if ($vacancy->applicants()->where('status', 'accepted')->whereKeyNot($applicant->id)->count() >= $vacancy->quota) {
            $fail('Kuota lowongan sudah penuh.');
        }

        $lead = $vacancy->proker->assignments()->where('proker_division_id', $vacancy->proker_division_id)
            ->where('role', ProkerAssignment::ROLE_KOORDINATOR)->value('id')
            ?? $vacancy->proker->assignments()->where('role', ProkerAssignment::ROLE_KETUPEL)->value('id');

        $assignment = ProkerAssignment::create([
            'proker_id' => $vacancy->proker_id,
            'membership_id' => $membership->id,
            'proker_division_id' => $vacancy->proker_division_id,
            'role' => ProkerAssignment::ROLE_MEMBER,
            'reports_to_id' => $lead,
        ]);

        $applicant->update(['status' => 'accepted', 'proker_assignment_id' => $assignment->id]);
    }

    private function membershipFor(int $userId, OprecVacancy $vacancy): ?Membership
    {
        return Membership::where('user_id', $userId)->where('term_id', $vacancy->proker->term_id)->where('status', 'active')->first();
    }

    private function inProker(OprecVacancy $vacancy, Membership $membership): bool
    {
        return $vacancy->proker->assignments()->where('membership_id', $membership->id)->exists();
    }

    private function openDivisions(?Term $term)
    {
        return ProkerDivision::with('proker')->whereHas('proker', fn ($q) => $q
            ->where('term_id', $term?->id)->where('status', '!=', ProkerStatus::Selesai->value))
            ->orderBy('proker_id')->orderBy('name');
    }

    private function validatedVacancy(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'quota' => ['required', 'integer', 'min:1', 'max:500'],
            'requirements' => ['nullable', 'string', 'max:1000'],
            'closes_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(OprecVacancy::STATUSES))],
        ]);
        // The chosen day is still open until midnight.
        $data['closes_at'] = filled($data['closes_at'] ?? null) ? Carbon::parse($data['closes_at'])->endOfDay() : null;

        return $data;
    }

    private function role(): string
    {
        $role = Access::me()['role'];
        abort_unless(in_array($role, ['hod', 'koor', 'anggota'], true), 403);

        return $role;
    }

    private function authorizeManage(Proker $proker): void
    {
        $this->role();
        abort_unless(ProkerAccess::canManage(Access::me(), $proker), 403);
    }
}
