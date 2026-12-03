<?php

namespace App\Support;

use App\Enums\ProkerStatus;
use App\Models\ProkerAssignment;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class Access
{
    private const DEFAULT = ['hod', 'Michelle Wijaya'];

    public static function me(): array
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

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
            'hod', 'pj' => 'dashboard',
            default => 'proker.index',
        };
    }

    /** HOD sees everything, a PJ the running prokers they supervise, koordinator and anggota the ones they work in. */
    public static function canSee(array $me, array $proker): bool
    {
        return match ($me['role']) {
            'hod' => true,
            'pj' => $proker['pj'] === $me['name'] && $proker['status'] === 'Berjalan',
            default => in_array(DummyData::roleIn($proker, $me['name']), ['K', 'Ko', 'A'], true),
        };
    }

    /** What the Proker page lists: the running ones for HOD, otherwise everything the person may open. */
    public static function listFor(array $me): array
    {
        $prokers = DummyData::prokers();

        return array_values($me['role'] === 'hod'
            ? array_filter($prokers, fn ($p) => $p['status'] === 'Berjalan')
            : array_filter($prokers, fn ($p) => self::canSee($me, $p)));
    }

    /** What a person does in one proker, in words: "Koordinator Event", "Anggota Tech", "Ketupel". */
    public static function roleLabel(array $proker, string $name): string
    {
        $in = fn (string $list) => implode(', ', array_column(array_filter($proker['divisions'], fn ($d) => in_array($name, $d[$list], true)), 'name'));

        return match (DummyData::roleIn($proker, $name)) {
            'K' => 'Ketupel',
            'PJ' => 'PJ',
            'Ko' => 'Koordinator '.$in('koor'),
            'A' => 'Anggota '.$in('anggota'),
            default => '–',
        };
    }

    /** Divisions of a proker that this person coordinates. */
    public static function divisionsCoordinated(array $proker, string $name): array
    {
        return array_values(array_column(array_filter($proker['divisions'], fn ($d) => in_array($name, $d['koor'], true)), 'name'));
    }
}
