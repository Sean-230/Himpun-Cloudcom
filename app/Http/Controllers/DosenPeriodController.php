<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\DivisionRequest;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerDivision;
use App\Models\Term;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Dosen Pembina, Tab 1 "Periode": periods, divisions and students of the organisation this user advises.
 * Every id from the request is checked against that organisation (404 otherwise).
 */
class DosenPeriodController extends Controller
{
    public function index(Request $request)
    {
        $org = $this->organisation();
        $terms = Term::where('organisation_id', $org->id)->orderByDesc('starts_on')->get();

        if ($request->filled('periode')) {
            $selected = $terms->firstWhere('id', (int) $request->query('periode')) ?? abort(404);
        } else {
            $selected = $terms->firstWhere('is_active', true) ?? $terms->first();
        }

        $divisions = collect();
        $jobdescs = collect();
        $memberships = collect();
        $carryCandidates = collect();

        if ($selected) {
            $divisions = Division::where('term_id', $selected->id)->withCount('memberships')->orderBy('name')->get();
            $jobdescs = Jobdesc::with('division')->where('term_id', $selected->id)->orderBy('id')->get();

            $memberships = Membership::with(['user', 'division', 'jobdesc'])
                ->withCount('prokerAssignments')
                ->where('organisation_id', $org->id)
                ->where('term_id', $selected->id)
                ->whereHas('user')
                ->get()
                ->sortBy(fn ($m) => $m->user->name)
                ->values();

            // Students of this organisation who are not yet in the selected period.
            $carryCandidates = User::whereHas('memberships', fn ($q) => $q->where('organisation_id', $org->id))
                ->whereDoesntHave('memberships', fn ($q) => $q->where('term_id', $selected->id))
                ->orderBy('name')
                ->get();
        }

        return view('dosen.index', compact('org', 'terms', 'selected', 'divisions', 'jobdescs', 'memberships', 'carryCandidates'));
    }

    /** Read-only overview of one period: every proker with its committee, progress and division requests. */
    public function show(Term $term)
    {
        $org = $this->organisation();
        $this->ensureTerm($org, $term);

        $prokers = Proker::where('organisation_id', $org->id)
            ->where('term_id', $term->id)
            ->with(['divisions.jobdescs', 'assignments.membership.user', 'budgetEntries'])
            ->orderBy('starts_on')
            ->orderBy('id')
            ->get();

        // withTrashed: a removed student's name stays on the tickets they were part of.
        $person = fn ($query) => $query->withTrashed();
        $requests = DivisionRequest::whereIn('proker_id', $prokers->pluck('id'))
            ->with(['fromDivision', 'toDivision', 'fromUser' => $person, 'toUser' => $person])
            ->latest()
            ->get()
            ->groupBy('proker_id');

        $progress = $prokers->mapWithKeys(function (Proker $proker) {
            $hariH = $proker->starts_on ?? $proker->ends_on;
            $jobs = $proker->divisions->flatMap->jobdescs;
            $overdue = $hariH && $proker->status->isOpen()
                ? $jobs->filter(fn ($job) => ! $job->done && $hariH->copy()->subDays($job->days_before)->lt(today()))->count()
                : 0;

            return [$proker->id => ['done' => $jobs->where('done', true)->count(), 'total' => $jobs->count(), 'overdue' => $overdue]];
        });

        return view('dosen.periode', compact('org', 'term', 'prokers', 'requests', 'progress'));
    }

    public function store(Request $request)
    {
        $org = $this->organisation();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20', 'regex:/^\d{2,4}\/\d{2,4}$/', Rule::unique('terms', 'name')->where('organisation_id', $org->id)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'copy_from' => ['nullable', 'integer'],
        ]);

        $source = filled($data['copy_from'] ?? null) ? $this->ownedTerm($org, (int) $data['copy_from']) : null;

        $term = DB::transaction(function () use ($org, $data, $source) {
            $term = Term::create([
                'organisation_id' => $org->id,
                'name' => $data['name'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'is_active' => false,
            ]);

            foreach (Jobdesc::DEFAULT_HOD_TITLES as $title) {
                Jobdesc::create([
                    'organisation_id' => $org->id,
                    'term_id' => $term->id,
                    'division_id' => null,
                    'title' => $title,
                    'level' => 'hod',
                ]);
            }

            if ($source) {
                // Extra titles without a division; the six defaults above are not repeated.
                $defaults = array_map('mb_strtolower', Jobdesc::DEFAULT_HOD_TITLES);
                $extras = Jobdesc::where('term_id', $source->id)->whereNull('division_id')->orderBy('id')->get()
                    ->reject(fn (Jobdesc $job) => in_array(mb_strtolower($job->title), $defaults, true));

                foreach ($extras as $job) {
                    Jobdesc::create([
                        'organisation_id' => $org->id,
                        'term_id' => $term->id,
                        'division_id' => null,
                        'title' => $job->title,
                        'description' => $job->description,
                        'level' => $job->level,
                    ]);
                }

                foreach ($source->divisions()->with('jobdescs')->get() as $division) {
                    $copy = Division::create([
                        'organisation_id' => $org->id,
                        'term_id' => $term->id,
                        'name' => $division->name,
                    ]);

                    foreach ($division->jobdescs as $job) {
                        Jobdesc::create([
                            'organisation_id' => $org->id,
                            'term_id' => $term->id,
                            'division_id' => $copy->id,
                            'title' => $job->title,
                            'description' => $job->description,
                            'level' => $job->level,
                        ]);
                    }
                }
            }

            return $term;
        });

        return redirect()->route('dosen.index', ['periode' => $term->id])
            ->with('success', 'Periode '.$term->name.' dibuat.');
    }

    public function activate(Term $term)
    {
        $org = $this->organisation();
        $this->ensureTerm($org, $term);

        DB::transaction(function () use ($org, $term) {
            Term::where('organisation_id', $org->id)->update(['is_active' => false]);
            $term->update(['is_active' => true]);
        });

        return back()->with('success', 'Periode '.$term->name.' sekarang aktif.');
    }

    public function storeDivision(Request $request, Term $term)
    {
        $org = $this->organisation();
        $this->ensureTerm($org, $term);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('divisions', 'name')->where('organisation_id', $org->id)->where('term_id', $term->id)],
        ]);

        DB::transaction(fn () => Division::create([
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'name' => trim($data['name']),
        ])->addDefaultJobdescs());

        return back()->with('success', 'Divisi berhasil ditambahkan.');
    }

    public function updateDivision(Request $request, Term $term, Division $division)
    {
        $org = $this->organisation();
        $this->ensureDivision($org, $term, $division);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('divisions', 'name')->where('organisation_id', $org->id)->where('term_id', $term->id)->ignore($division->id)],
        ]);

        $division->update(['name' => trim($data['name'])]);

        return back()->with('success', 'Nama divisi diperbarui.');
    }

    public function destroyDivision(Term $term, Division $division)
    {
        $org = $this->organisation();
        $this->ensureDivision($org, $term, $division);

        // Refuse rather than cascade: members and proker divisions must keep pointing at a real division.
        $inUse = Membership::where('division_id', $division->id)->exists()
            || Membership::whereIn('jobdesc_id', Jobdesc::where('division_id', $division->id)->select('id'))->exists()
            || ProkerDivision::where('division_id', $division->id)->exists();

        if ($inUse) {
            return back()->withErrors(['division' => 'Divisi '.$division->name.' tidak bisa dihapus karena masih punya anggota atau dipakai di proker.']);
        }

        DB::transaction(function () use ($division) {
            // Its jobdescs are only templates here; left behind they would turn into HOD slots.
            Jobdesc::where('division_id', $division->id)->delete();
            $division->delete();
        });

        return back()->with('success', 'Divisi berhasil dihapus.');
    }

    public function storeJobdesc(Request $request, Term $term)
    {
        $org = $this->organisation();
        $this->ensureTerm($org, $term);

        $data = $request->validate([
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')->where('term_id', $term->id)],
            'title' => ['required', 'string', 'max:100'],
            'level' => ['required', Rule::in(array_keys(Jobdesc::LEVELS))],
        ]);

        Jobdesc::create([
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'division_id' => $data['division_id'] ?? null,
            'title' => $data['title'],
            'level' => $data['level'],
        ]);

        return back()->with('success', 'Jabatan ditambahkan.');
    }

    public function updateJobdesc(Request $request, Term $term, Jobdesc $jobdesc)
    {
        $org = $this->organisation();
        $this->ensureTerm($org, $term);
        abort_unless($jobdesc->organisation_id == $org->id && $jobdesc->term_id == $term->id, 404);

        $jobdesc->update($request->validate([
            'title' => ['required', 'string', 'max:100'],
            'level' => ['required', Rule::in(array_keys(Jobdesc::LEVELS))],
        ]));

        return back()->with('success', 'Jabatan diperbarui.');
    }

    public function storeStudent(Request $request, Term $term)
    {
        $org = $this->organisation();
        $this->ensureTerm($org, $term);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'division_id' => ['nullable', 'integer'],
            'jobdesc_id' => ['required', 'integer'],
        ]);

        [$divisionId, $jobdescId] = $this->placement($org, $term, $data);

        $email = trim($data['email']);
        $nim = trim($data['nim']);

        // An existing account is never overwritten here; returning students are carried over instead.
        $taken = User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->orWhere('nim', $nim)
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'email' => 'Email atau NIM sudah terdaftar. Data akun tidak diubah. Untuk mahasiswa lama, pakai "Bawa dari periode lalu".',
            ]);
        }

        DB::transaction(function () use ($data, $email, $nim, $org, $term, $divisionId, $jobdescId) {
            $user = User::create([
                'name' => trim($data['name']),
                'nim' => $nim,
                'email' => $email,
                'password' => null,
                'activated_at' => null,
            ]);

            Membership::create([
                'user_id' => $user->id,
                'organisation_id' => $org->id,
                'term_id' => $term->id,
                'division_id' => $divisionId,
                'jobdesc_id' => $jobdescId,
                'status' => 'active',
            ]);
        });

        return back()->with('success', 'Mahasiswa ditambahkan. Ia perlu mengaktivasi akun lewat /register.');
    }

    public function carryStudent(Request $request, Term $term)
    {
        $org = $this->organisation();
        $this->ensureTerm($org, $term);

        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'division_id' => ['nullable', 'integer'],
            'jobdesc_id' => ['required', 'integer'],
        ]);

        // Only students who have been in this organisation before; the existing account is reused as is.
        $user = User::whereKey($data['user_id'])
            ->whereHas('memberships', fn ($q) => $q->where('organisation_id', $org->id))
            ->firstOrFail();

        [$divisionId, $jobdescId] = $this->placement($org, $term, $data);

        if (Membership::where('user_id', $user->id)->where('term_id', $term->id)->exists()) {
            throw ValidationException::withMessages(['user_id' => 'Mahasiswa ini sudah ada di periode '.$term->name.'.']);
        }

        Membership::create([
            'user_id' => $user->id,
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'division_id' => $divisionId,
            'jobdesc_id' => $jobdescId,
            'status' => 'active',
        ]);

        return back()->with('success', $user->name.' dibawa ke periode '.$term->name.'.');
    }

    public function destroyMembership(Term $term, Membership $membership)
    {
        $org = $this->organisation();
        $this->ensureTerm($org, $term);
        abort_unless($membership->organisation_id == $org->id && $membership->term_id == $term->id, 404);

        if ($membership->prokerAssignments()->exists()) {
            return back()->withErrors(['membership' => 'Anggota ini punya penugasan proker di periode '.$term->name.', jadi tidak bisa dilepas.']);
        }

        // Without any membership the account cannot be listed, carried over or added again.
        if (! Membership::where('user_id', $membership->user_id)->where('organisation_id', $org->id)->whereKeyNot($membership->id)->exists()) {
            return back()->withErrors(['membership' => 'Ini satu-satunya periode mahasiswa ini. Kalau salah input, hapus akunnya lewat Daftar Mahasiswa.']);
        }

        $membership->delete();

        return back()->with('success', 'Keanggotaan dihapus dari periode '.$term->name.'. Akun mahasiswa tetap ada.');
    }

    /** The organisation this user advises. Everything below is scoped to it. */
    private function organisation(): Organisation
    {
        return Auth::user()->advisedOrganisations()->orderBy('id')->firstOrFail();
    }

    private function ownedTerm(Organisation $org, int $id): Term
    {
        return Term::where('organisation_id', $org->id)->whereKey($id)->firstOrFail();
    }

    private function ensureTerm(Organisation $org, Term $term): void
    {
        abort_unless($term->organisation_id == $org->id, 404);
    }

    private function ensureDivision(Organisation $org, Term $term, Division $division): void
    {
        $this->ensureTerm($org, $term);
        abort_unless($division->organisation_id == $org->id && $division->term_id == $term->id, 404);
    }

    /**
     * Resolve the division and jobdesc chosen in a form. Both must belong to the term; the jobdesc must sit in the division chosen.
     *
     * @return array{0: ?int, 1: int}
     */
    private function placement(Organisation $org, Term $term, array $data): array
    {
        $divisionId = filled($data['division_id'] ?? null)
            ? Division::where('organisation_id', $org->id)->where('term_id', $term->id)->whereKey($data['division_id'])->firstOrFail()->id
            : null;

        $jobdesc = Jobdesc::where('organisation_id', $org->id)->where('term_id', $term->id)->whereKey($data['jobdesc_id'])->firstOrFail();

        if ($jobdesc->division_id != $divisionId) {
            throw ValidationException::withMessages(['jobdesc_id' => 'Jobdesc ini bukan bagian dari divisi yang dipilih.']);
        }

        return [$divisionId, $jobdesc->id];
    }
}
