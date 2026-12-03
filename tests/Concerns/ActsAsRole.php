<?php

namespace Tests\Concerns;

use App\Models\Division;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Term;
use App\Models\User;
use Tests\TestCase;

/**
 * @mixin TestCase
 */
trait ActsAsRole
{
    protected function actingAsRole(string $role = 'hod'): User
    {
        $org = Organisation::firstOrCreate(
            ['slug' => 'su-imt'],
            ['name' => 'SU IMT', 'type' => 'himpunan', 'faculty' => 'School of Information Technology']
        );

        $term = Term::firstOrCreate(
            ['organisation_id' => $org->id, 'name' => '2025/2026'],
            ['starts_on' => '2025-08-01', 'ends_on' => '2026-07-31', 'is_active' => true]
        );

        $division = $role === 'hod'
            ? null
            : Division::firstOrCreate(['organisation_id' => $org->id, 'name' => 'Tech']);

        $level = match ($role) {
            'hod' => 'hod',
            'koor' => 'koordinator',
            default => 'staff',
        };

        $jobdesc = Jobdesc::firstOrCreate([
            'organisation_id' => $org->id,
            'division_id' => $division?->id,
            'title' => strtoupper($role),
            'level' => $level,
        ]);

        $user = User::factory()->create();

        Membership::create([
            'user_id' => $user->id,
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'division_id' => $division?->id,
            'jobdesc_id' => $jobdesc->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        return $user;
    }

    protected function as(string $role, string $person): static
    {
        return $this->withoutVite()->withSession([
            'demo_role' => $role,
            'demo_user' => $person,
        ]);
    }
}
