<?php

namespace App\Support;

use App\Models\Term;
use Illuminate\Support\Facades\Auth;

class Access
{
    private const DEFAULT = ['hod', 'Michelle Wijaya'];

    public static function me(): array
    {
        if (Auth::check()) {
            /** @var \App\Models\User $user */
            $user = Auth::user();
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

            return [
                'id' => $user->id,
                'role' => $role,
                'name' => $user->name,
                'label' => DummyData::ROLES[$role] ?? 'Anggota',
            ];
        }

        if (app()->environment(['local', 'testing'])) {
            $role = session('demo_role');
            $name = session('demo_user');

            if (! isset(DummyData::ROLES[$role]) || ! in_array($name, DummyData::peopleFor($role), true)) {
                [$role, $name] = self::DEFAULT;
            }

            return ['id' => null, 'role' => $role, 'name' => $name, 'label' => DummyData::ROLES[$role]];
        }

        return ['id' => null, 'role' => 'guest', 'name' => 'Tamu', 'label' => 'Tamu'];
    }

    public static function is(string ...$roles): bool
    {
        return in_array(self::me()['role'], $roles, true);
    }

    /** Route name of the first page each role should land on. */
    public static function home(array $me): string
    {
        return in_array($me['role'], ['hod', 'pj'], true) ? 'dashboard' : 'proker.index';
    }

    public static function canSee(array $me, array $proker): bool
    {
        return ProkerAccess::canSee($me, $proker);
    }

    public static function listFor(array $me): array
    {
        return ProkerAccess::listFor($me);
    }

    public static function roleLabel(array $proker, string $name): string
    {
        return ProkerAccess::roleLabel($proker, $name);
    }

    public static function divisionsCoordinated(array $proker, string $name): array
    {
        return ProkerAccess::divisionsCoordinated($proker, $name);
    }
}