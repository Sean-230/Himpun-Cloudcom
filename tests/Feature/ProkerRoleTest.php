<?php

namespace Tests\Feature;

use App\Enums\ProkerStatus;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\Term;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

/**
 * Access::me() takes the role from the jobdesc level, then upgrades a non-HOD to 'koor'
 * when they coordinate a division in a proker that is not Selesai.
 */
class ProkerRoleTest extends TestCase
{
    use ActsAsRole;
    use RefreshDatabase;

    /** Gives the logged-in user a koordinator assignment in a proker with the given status. */
    private function coordinateProker(ProkerStatus $status): void
    {
        $org = Organisation::where('slug', 'su-imt')->firstOrFail();
        $term = Term::where('organisation_id', $org->id)->where('is_active', true)->firstOrFail();
        $membership = Membership::where('user_id', auth()->id())->firstOrFail();

        $proker = Proker::create([
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'name' => 'Proker '.$status->value,
            'type' => 'new',
            'status' => $status,
        ]);

        $division = ProkerDivision::create(['proker_id' => $proker->id, 'name' => 'Tech']);

        ProkerAssignment::create([
            'proker_id' => $proker->id,
            'membership_id' => $membership->id,
            'proker_division_id' => $division->id,
            'role' => ProkerAssignment::ROLE_KOORDINATOR,
        ]);
    }

    public function test_staff_coordinating_an_open_proker_is_koor(): void
    {
        $this->actingAsRole('anggota');
        $this->coordinateProker(ProkerStatus::Berjalan);

        $this->assertSame('koor', Access::me()['role']);
    }

    public function test_staff_coordinating_a_finished_proker_is_anggota(): void
    {
        $this->actingAsRole('anggota');
        $this->coordinateProker(ProkerStatus::Selesai);

        $this->assertSame('anggota', Access::me()['role']);
    }

    public function test_hod_with_a_koordinator_assignment_stays_hod(): void
    {
        $this->actingAsRole('hod');
        $this->coordinateProker(ProkerStatus::Berjalan);

        $this->assertSame('hod', Access::me()['role']);
    }

    public function test_plain_staff_without_assignments_is_anggota(): void
    {
        $this->actingAsRole('anggota');

        $this->assertSame('anggota', Access::me()['role']);
    }
}
