<?php

namespace App\Http\Controllers;

use App\Models\DivisionRequest;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\ProkerAssignment;
use App\Models\User;
use App\Support\ProkerAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Dosen Pembina, Tab 2 "Daftar Mahasiswa": students of the organisation this user advises.
 * Every student is checked against that organisation first (404 otherwise).
 */
class DosenStudentController extends Controller
{
    public function index(Request $request)
    {
        $org = $this->organisation();
        $q = trim((string) $request->query('q', ''));

        $students = User::withTrashed()
            ->whereHas('memberships', fn ($m) => $m->where('organisation_id', $org->id))
            ->with(['memberships' => fn ($m) => $m->where('organisation_id', $org->id)->with('term')])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.mb_strtolower($q).'%';
                $query->where(fn ($w) => $w
                    ->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(nim) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like]));
            })
            ->orderBy('name')
            ->get();

        return view('dosen.students.index', compact('org', 'students', 'q'));
    }

    public function show(User $user)
    {
        $org = $this->organisation();
        $this->ensureStudent($org, $user);

        $memberships = Membership::with(['term', 'division', 'jobdesc'])
            ->where('user_id', $user->id)
            ->where('organisation_id', $org->id)
            ->get()
            ->sortByDesc(fn ($m) => $m->term->starts_on)
            ->values();

        // summaryForUser covers every organisation; keep only this one.
        $summary = ProkerAccess::summaryForUser($user);
        $inOrg = fn ($assignments) => $assignments
            ->filter(fn ($as) => $as->proker->organisation_id == $org->id)
            ->map(fn ($as) => (object) [
                'proker' => $as->proker,
                'role' => ProkerAccess::roleLabel($as->proker, $user),
            ])
            ->values();

        $active = $inOrg($summary['active']);
        $past = $inOrg($summary['past']);

        return view('dosen.students.show', compact('org', 'user', 'memberships', 'active', 'past'));
    }

    public function resetPassword(User $user)
    {
        $org = $this->organisation();
        $this->ensureStudent($org, $user);

        if ($message = $this->refusal($org, $user)) {
            return back()->withErrors(['student' => $message]);
        }

        DB::transaction(function () use ($user) {
            // Null password and activated_at put the account back in the pre-registered state for /register.
            $user->forceFill([
                'password' => null,
                'activated_at' => null,
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        return back()->with('success', 'Kata sandi '.$user->name.' direset. Ia perlu mengaktivasi ulang lewat /register.');
    }

    public function destroy(User $user)
    {
        $org = $this->organisation();
        $this->ensureStudent($org, $user);

        if ($message = $this->refusal($org, $user)) {
            return back()->withErrors(['student' => $message]);
        }

        $hasHistory = $this->hasHistory($user);

        DB::transaction(function () use ($user, $org, $hasHistory) {
            DB::table('sessions')->where('user_id', $user->id)->delete();

            if ($hasHistory) {
                // Keep every history row; the membership is marked as no longer current.
                Membership::where('user_id', $user->id)
                    ->where('organisation_id', $org->id)
                    ->update(['status' => 'alumni']);

                $user->delete();

                return;
            }

            // No history: nothing else points at these rows, so they can go for good.
            Membership::where('user_id', $user->id)->where('organisation_id', $org->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->forceDelete();
        });

        $message = $hasHistory
            ? 'Mahasiswa dinonaktifkan. Riwayat proker dan pengajuannya tetap tersimpan.'
            : 'Akun mahasiswa dihapus karena tidak punya riwayat.';

        return redirect()->route('dosen.mahasiswa.index')->with('success', $message);
    }

    /** The organisation this user advises. Everything below is scoped to it. */
    private function organisation(): Organisation
    {
        return Auth::user()->advisedOrganisations()->orderBy('id')->firstOrFail();
    }

    private function ensureStudent(Organisation $org, User $user): void
    {
        abort_unless(Membership::where('user_id', $user->id)->where('organisation_id', $org->id)->exists(), 404);
    }

    /** Why this student must not be reset or deleted from here, or null when it may. */
    private function refusal(Organisation $org, User $user): ?string
    {
        if ($user->trashed()) {
            return 'Akun ini sudah dinonaktifkan.';
        }

        if ($user->id === Auth::id()) {
            return 'Anda tidak bisa mengubah akun Anda sendiri.';
        }

        if ($user->isAdvisor()) {
            return 'Akun Dosen Pembina tidak bisa direset atau dihapus dari sini.';
        }

        if (Membership::where('user_id', $user->id)->where('organisation_id', '!=', $org->id)->exists()) {
            return 'Mahasiswa ini juga terdaftar di organisasi lain. Hubungi admin untuk mengubahnya.';
        }

        return null;
    }

    /** Any row that points at this student and must survive. Membership rows alone are not history. */
    private function hasHistory(User $user): bool
    {
        $membershipIds = Membership::where('user_id', $user->id)->pluck('id');

        return ProkerAssignment::whereIn('membership_id', $membershipIds)->exists()
            || DivisionRequest::where('from_user_id', $user->id)->orWhere('to_user_id', $user->id)->exists()
            || DB::table('interns')->whereIn('membership_id', $membershipIds)->exists()
            || DB::table('oprec_applicants')->where('user_id', $user->id)->exists()
            || DB::table('budget_entries')->where('recorded_by', $user->id)->orWhere('decided_by', $user->id)->exists()
            || DB::table('documents')->where('uploaded_by', $user->id)->exists();
    }
}
