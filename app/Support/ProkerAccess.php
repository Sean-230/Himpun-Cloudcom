<?php

namespace App\Support;

use App\Enums\ProkerStatus;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProkerAccess
{
    /** Prokers where this person is HOD Proker: a per-proker committee role, not the Student Union HOD. A finished proker is an archive, so it is left out. */
    public static function hodProkerIds(array $me): Collection
    {
        return ProkerAssignment::where('role', ProkerAssignment::ROLE_HOD)
            ->whereHas('proker', fn ($q) => $q->where('status', '!=', ProkerStatus::Selesai->value))
            ->whereHas('membership', fn ($q) => $q->where('user_id', $me['id']))
            ->pluck('proker_id');
    }

    /** Meetings, timeline, to-dos and oprec of a proker: Student Union HOD, or its HOD Proker. */
    public static function canManage(array $me, Proker $proker): bool
    {
        return $me['role'] === 'hod' || self::hodProkerIds($me)->contains($proker->id);
    }

    /**
     * Determine if a user can edit a specific proker.
     */
    public static function canEdit(array $me, Proker $proker): bool
    {
        if ($me['role'] === 'hod') {
            return true;
        }

        // A finished proker is an archive: only HOD touches it.
        if ($proker->status === ProkerStatus::Selesai) {
            return false;
        }

        // PJ bisa edit proker yang dipegang
        return $proker->assignments()
            ->whereHas('membership', fn ($q) => $q->where('user_id', auth()->id()))
            ->where('role', ProkerAssignment::ROLE_KETUPEL)
            ->exists();
    }

    /**
     * Determine if a user can see a specific proker.
     */
    public static function canSee(array $me, Proker $proker): bool
    {
        if ($me['role'] === 'hod') {
            return true;
        }

        // Koordinator & Anggota see prokers they are assigned to
        return $proker->assignments()
            ->whereHas('membership', fn ($q) => $q->where('user_id', auth()->id()))
            ->exists();
    }

    /** Only a Koordinator of this proker writes its budget, while it is not finished; HOD approves it. */
    public static function canRecordBudget(array $me, Proker $proker): bool
    {
        return $proker->status !== ProkerStatus::Selesai && $proker->assignments()
            ->where('role', ProkerAssignment::ROLE_KOORDINATOR)
            ->whereHas('membership', fn ($q) => $q->where('user_id', $me['id']))
            ->exists();
    }

    /** Budgets are read by HOD, and by the PJ, HOD Proker and Koordinators of a proker that is not finished. */
    public static function canSeeBudget(array $me, Proker $proker): bool
    {
        return $me['role'] === 'hod' || self::budgetProkers($me)->whereKey($proker->id)->exists();
    }

    /** Prokers whose budget this user may read. HOD gets the active period's. */
    public static function budgetProkers(array $me): Builder
    {
        if ($me['role'] === 'hod') {
            return Proker::whereHas('term', fn ($q) => $q->where('is_active', true));
        }

        return Proker::where('status', '!=', ProkerStatus::Selesai->value)->whereHas('assignments', fn ($q) => $q
            ->whereIn('role', [ProkerAssignment::ROLE_KETUPEL, ProkerAssignment::ROLE_HOD, ProkerAssignment::ROLE_KOORDINATOR])
            ->whereHas('membership', fn ($m) => $m->where('user_id', $me['id'])));
    }

    /**
     * List prokers visible to the user.
     */
    public static function listFor(array $me)
    {
        $query = Proker::with(['organisation', 'term', 'divisions']);

        if ($me['role'] === 'hod') {
            // HOD sees all non-completed prokers in the main list
            return $query->where('status', '!=', ProkerStatus::Selesai)->get();
        }

        // Koordinator & Anggota
        return $query->whereHas('assignments', function ($q) {
            $q->whereHas('membership', fn ($m) => $m->where('user_id', auth()->id()));
        })->get();
    }

    /**
     * Get the role label for a user in a specific proker.
     */
    public static function roleLabel(Proker $proker, User $user): string
    {
        $assignment = $proker->assignments()
            ->whereHas('membership', fn ($q) => $q->where('user_id', $user->id))
            ->with('prokerDivision')
            ->first();

        if (! $assignment) {
            return '–';
        }

        return match ($assignment->role) {
            ProkerAssignment::ROLE_KETUPEL => 'PJ',
            ProkerAssignment::ROLE_HOD => 'HOD Proker',
            ProkerAssignment::ROLE_KOORDINATOR => 'Koordinator '.($assignment->prokerDivision?->name ?? ''),
            ProkerAssignment::ROLE_MEMBER => 'Anggota '.($assignment->prokerDivision?->name ?? ''),
            default => '–',
        };
    }

    /**
     * Get the PJ name for a proker.
     */
    public static function ketupelName(Proker $proker): ?string
    {
        return $proker->assignments
            ->where('role', ProkerAssignment::ROLE_KETUPEL)
            ->first()
            ?->membership->user->name;
    }

    /** Get the HOD Proker name for a proker. */
    public static function hodName(Proker $proker): ?string
    {
        return $proker->assignments
            ->firstWhere('role', ProkerAssignment::ROLE_HOD)
            ?->membership->user->name;
    }

    /**
     * Divisions of a proker that this user coordinates.
     */
    public static function divisionsCoordinated(Proker $proker, User $user): array
    {
        return $proker->assignments()
            ->whereHas('membership', fn ($q) => $q->where('user_id', $user->id))
            ->where('role', ProkerAssignment::ROLE_KOORDINATOR)
            ->with('prokerDivision')
            ->get()
            ->map(fn ($a) => $a->prokerDivision?->name)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Summary of prokers for a specific user (for Dosen Pembina view).
     */
    public static function summaryForUser(User $user): array
    {
        $assignments = ProkerAssignment::whereHas('membership', fn ($q) => $q->where('user_id', $user->id))
            ->with(['proker', 'prokerDivision'])
            ->get();

        return [
            'active' => $assignments->filter(fn ($as) => $as->proker->status !== ProkerStatus::Selesai),
            'past' => $assignments->filter(fn ($as) => $as->proker->status === ProkerStatus::Selesai),
        ];
    }
}
