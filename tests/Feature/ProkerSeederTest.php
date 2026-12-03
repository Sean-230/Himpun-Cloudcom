<?php

namespace Tests\Feature;

use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\ProkerDivisionJobdesc;
use App\Models\ProkerMeeting;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Database\Seeders\RequestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProkerSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_proker_seeder_is_idempotent_and_coexists_with_request_seeder(): void
    {
        $this->seed(OrganisationSeeder::class);
        $this->seed(ProkerSeeder::class);

        $counts = fn () => [
            Proker::count(),
            ProkerDivision::count(),
            ProkerAssignment::count(),
            ProkerDivisionJobdesc::count(),
            ProkerMeeting::count(),
        ];
        $first = $counts();

        $this->seed(ProkerSeeder::class);
        $this->assertSame($first, $counts(), 'Second ProkerSeeder run must not create duplicates.');

        $this->seed(RequestSeeder::class);

        $this->assertSame(7, Proker::count());
        $this->assertSame(1, Proker::where('name', 'Techfest UC 2026')->count());

        $duplicates = ProkerAssignment::query()
            ->selectRaw('proker_id, membership_id')
            ->groupBy('proker_id', 'membership_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();
        $this->assertCount(0, $duplicates, 'One assignment per membership per proker.');

        $this->assertGreaterThan(0, ProkerDivision::count());
        $this->assertGreaterThan(0, ProkerAssignment::count());
        $this->assertGreaterThan(0, ProkerDivisionJobdesc::count());
        $this->assertSame(4, ProkerMeeting::count());
    }
}
