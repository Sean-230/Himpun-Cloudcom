<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Intern;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Term;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Internship programme of the active period, run by HOD. Each cabinet may give it its own name. */
class InternshipController extends Controller
{
    public function index()
    {
        $term = $this->term();
        $members = Membership::with(['user', 'division', 'jobdesc'])
            ->where('term_id', $term->id)->where('status', 'active')->whereHas('user', fn ($q) => $q->whereNull('deleted_at'))
            ->get()->sortBy(fn ($m) => $m->user->name)->values();
        $interns = Intern::with(['membership.user', 'membership.division', 'mentor.user'])
            ->whereHas('membership', fn ($q) => $q->where('term_id', $term->id))
            ->orderBy('cohort')->orderBy('id')->get();

        return view('internship.index', [
            'term' => $term,
            'programName' => $term->organisation->internshipName(),
            'interns' => $interns,
            'members' => $members,
            'divisions' => Division::where('term_id', $term->id)->orderBy('name')->get(),
        ]);
    }

    public function rename(Request $request)
    {
        $data = $request->validate(['internship_name' => ['nullable', 'string', 'max:40']]);
        $this->term()->organisation->update(['internship_name' => trim((string) ($data['internship_name'] ?? '')) ?: null]);

        return back()->with('success', 'Nama program diperbarui.');
    }

    /** Add an intern: either someone already in the period, or a new person who then activates via /register. */
    public function store(Request $request)
    {
        $term = $this->term();
        $data = $request->validate([
            'membership_id' => ['nullable', 'integer'],
            'name' => ['required_without:membership_id', 'nullable', 'string', 'max:255'],
            'nim' => ['required_without:membership_id', 'nullable', 'string', 'max:50'],
            'email' => ['required_without:membership_id', 'nullable', 'email', 'max:255'],
            'division_id' => ['required_without:membership_id', 'nullable', Rule::exists('divisions', 'id')->where('term_id', $term->id)],
            'cohort' => ['required', 'string', 'max:40'],
            'mentor_membership_id' => ['nullable', 'integer', Rule::exists('memberships', 'id')->where('term_id', $term->id)],
        ]);

        DB::transaction(function () use ($data, $term) {
            $membership = filled($data['membership_id'] ?? null)
                ? Membership::where('term_id', $term->id)->findOrFail($data['membership_id'])
                : $this->register($term, $data);

            if (Intern::where('membership_id', $membership->id)->exists()) {
                throw ValidationException::withMessages(['membership_id' => 'Orang ini sudah terdaftar sebagai peserta.']);
            }
            $this->checkMentor($data['mentor_membership_id'] ?? null, $membership->id);

            Intern::create([
                'membership_id' => $membership->id,
                'mentor_membership_id' => $data['mentor_membership_id'] ?? null,
                'cohort' => $data['cohort'],
                'status' => 'active',
            ]);
        });

        return back()->with('success', 'Peserta ditambahkan.');
    }

    public function update(Request $request, Intern $intern)
    {
        $term = $this->term();
        abort_unless((int) $intern->membership->term_id === $term->id, 404);

        $data = $request->validate([
            'mentor_membership_id' => ['nullable', 'integer', Rule::exists('memberships', 'id')->where('term_id', $term->id)],
            'score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(array_keys(Intern::STATUSES))],
        ]);
        $this->checkMentor($data['mentor_membership_id'] ?? null, $intern->membership_id);

        DB::transaction(function () use ($intern, $data) {
            $intern->update($data);

            // Passing is the induction: someone registered as "Intern" becomes an ordinary member of the division.
            $membership = $intern->membership;
            if ($data['status'] === 'passed' && $membership->jobdesc?->title === 'Intern') {
                $membership->update(['jobdesc_id' => $this->jobdesc($membership, 'Anggota')->id]);
            }
        });

        return back()->with('success', 'Data peserta diperbarui.');
    }

    private function register(Term $term, array $data): Membership
    {
        $email = trim($data['email']);
        $nim = trim($data['nim']);

        if (User::withTrashed()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->orWhere('nim', $nim)->exists()) {
            throw ValidationException::withMessages(['email' => 'Email atau NIM sudah terdaftar. Pilih orangnya dari daftar anggota.']);
        }

        $user = User::create(['name' => trim($data['name']), 'nim' => $nim, 'email' => $email, 'password' => null, 'activated_at' => null]);
        $membership = new Membership([
            'user_id' => $user->id,
            'organisation_id' => $term->organisation_id,
            'term_id' => $term->id,
            'division_id' => (int) $data['division_id'],
            'status' => 'active',
        ]);
        $membership->jobdesc_id = $this->jobdesc($membership, 'Intern')->id;
        $membership->save();

        return $membership;
    }

    private function jobdesc(Membership $membership, string $title): Jobdesc
    {
        return Jobdesc::firstOrCreate([
            'organisation_id' => $membership->organisation_id,
            'term_id' => $membership->term_id,
            'division_id' => $membership->division_id,
            'title' => $title,
        ], ['level' => 'staff']);
    }

    private function checkMentor(mixed $mentorId, int $membershipId): void
    {
        if ($mentorId && (int) $mentorId === $membershipId) {
            throw ValidationException::withMessages(['mentor_membership_id' => 'Peserta tidak bisa menjadi mentor dirinya sendiri.']);
        }
    }

    private function term(): Term
    {
        return Term::with('organisation')->where('is_active', true)->firstOrFail();
    }
}
