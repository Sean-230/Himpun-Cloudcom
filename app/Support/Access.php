<?php

namespace App\Support;

use App\Enums\ProkerStatus;
use App\Models\ProkerAssignment;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class Access
{
    /** Header label per role. Dosen and guest are labelled where they are resolved. */
    public const ROLE_LABELS = ['hod' => 'HOD', 'koor' => 'Koordinator', 'anggota' => 'Anggota'];

    /**
     * The acting person: id, role, name and label. Guests are always role 'guest'.
     * Memoized per request, keyed by user id, because the layout and several controllers ask again.
     */
    public static function me(): array
    {
        $user = Auth::user();

        if (! $user) {
            return ['id' => null, 'role' => 'guest', 'name' => 'Tamu', 'label' => 'Tamu'];
        }

        $key = 'access.me.'.$user->id;
        $attributes = request()->attributes;

        if (! $attributes->has($key)) {
            $attributes->set($key, self::resolve($user));
        }

        return $attributes->get($key);
    }

    private static function resolve(User $user): array
    {
        // Dosen Pembina is decided by the advisor link, not by a membership, so check it first.
        if ($user->isAdvisor()) {
            return ['id' => $user->id, 'role' => 'dosen', 'name' => $user->name, 'label' => 'Dosen Pembina'];
        }

        $term = Term::where('is_active', true)->first();

        $membership = $user->memberships()
            ->with('jobdesc')
            ->when($term, fn ($q) => $q->where('term_id', $term->id))
            ->where('status', 'active')
            ->first();

        $role = match ($membership?->jobdesc?->level) {
            'hod', 'dosen' => 'hod',
            'koordinator' => 'koor',
            default => 'anggota',
        };

        // A staff member who coordinates a division in an open proker acts as koor there.
        if ($role !== 'hod' && self::coordinatesOpenProker($user)) {
            $role = 'koor';
        }

        return [
            'id' => $user->id,
            'role' => $role,
            'name' => $user->name,
            'label' => $role === 'anggota' && $membership?->jobdesc?->title === 'Intern' ? 'Magang' : (self::ROLE_LABELS[$role] ?? 'Anggota'),
        ];
    }

    private static function coordinatesOpenProker(User $user): bool
    {
        return ProkerAssignment::where('role', ProkerAssignment::ROLE_KOORDINATOR)
            ->whereHas('membership', fn ($q) => $q->where('user_id', $user->id))
            ->whereHas('proker', fn ($q) => $q->where('status', '!=', ProkerStatus::Selesai->value))
            ->exists();
    }

    public static function is(string ...$roles): bool
    {
        return in_array(self::me()['role'], $roles, true);
    }

    /** Route name of the first page each role should land on. */
    public static function home(array $me): string
    {
        return match ($me['role']) {
            'dosen' => 'dosen.index',
            'hod', 'koor', 'anggota' => 'dashboard',
            default => 'proker.index',
        };
    }
}
