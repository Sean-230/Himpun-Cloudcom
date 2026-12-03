<?php

namespace App\Support;

use App\Enums\ProkerStatus;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\User;

class ProkerAccess
{
    /**
     * Determine if a user can edit a specific proker.
     */
    public static function canEdit(array $me, Proker $proker): bool
    {
        if ($me['role'] === 'hod') {
            return true;
        }

        // PJ dan Ketupel bisa edit proker yang mereka pegang
        return $proker->assignments()
            ->whereHas('membership', fn ($q) => $q->where('user_id', auth()->id()))
            ->whereIn('role', [ProkerAssignment::ROLE_PJ, ProkerAssignment::ROLE_KETUPEL])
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

        if ($me['role'] === 'pj') {
            // Check if user is assigned as PJ in this proker
            return $proker->assignments()
                ->whereHas('membership', fn ($q) => $q->where('user_id', auth()->id()))
                ->where('role', ProkerAssignment::ROLE_PJ)
                ->whereHas('proker', fn ($q) => $q->where('status', ProkerStatus::Berjalan))
                ->exists();
        }

        // Koordinator & Anggota see prokers they are assigned to
        return $proker->assignments()
            ->whereHas('membership', fn ($q) => $q->where('user_id', auth()->id()))
            ->exists();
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

        if ($me['role'] === 'pj') {
            return $query->whereHas('assignments', function ($q) {
                $q->whereHas('membership', fn ($m) => $m->where('user_id', auth()->id()))
                    ->where('role', ProkerAssignment::ROLE_PJ);
            })->where('status', ProkerStatus::Berjalan)->get();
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
            ProkerAssignment::ROLE_KETUPEL => 'Ketupel',
            ProkerAssignment::ROLE_PJ => 'PJ',
            ProkerAssignment::ROLE_KOORDINATOR => 'Koordinator '.($assignment->prokerDivision?->name ?? ''),
            ProkerAssignment::ROLE_MEMBER => 'Anggota '.($assignment->prokerDivision?->name ?? ''),
            default => '–',
        };
    }

    /**
     * Get the Ketupel name for a proker.
     */
    public static function ketupelName(Proker $proker): ?string
    {
        return $proker->assignments
            ->where('role', ProkerAssignment::ROLE_KETUPEL)
            ->first()
            ?->membership->user->name;
    }

    /**
     * Get the PJ name for a proker.
     */
    public static function pjName(Proker $proker): ?string
    {
        return $proker->assignments
            ->where('role', ProkerAssignment::ROLE_PJ)
            ->first()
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
