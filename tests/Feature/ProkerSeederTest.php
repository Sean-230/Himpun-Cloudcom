<?php

namespace Tests\Feature;

use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\ProkerDivisionJobdesc;
use App\Models\ProkerMeeting;
use App\Models\Term;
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

    public function test_seeded_prokers_store_hari_h_in_starts_on(): void
    {
        $this->seed(OrganisationSeeder::class);

        // Simulate a row written by the old seeder, which put Hari-H in ends_on.
        Proker::create([
            'organisation_id' => Organisation::where('slug', 'su-imt')->value('id'),
            'term_id' => Term::where('is_active', true)->value('id'),
            'name' => 'Techfest UC 2026',
            'type' => 'repeat',
            'status' => 'Usulan',
            'ends_on' => '2026-01-01',
        ]);

        $this->seed(ProkerSeeder::class);

        $this->assertGreaterThan(0, Proker::count());
        $this->assertSame(0, Proker::whereNull('starts_on')->count(), 'Every seeded proker needs a Hari-H in starts_on.');
        $this->assertSame(0, Proker::whereNotNull('ends_on')->count(), 'Old seeder wrote Hari-H to ends_on; it must be cleared.');
        $this->assertSame('2026-12-12', Proker::where('name', 'Techfest UC 2026')->firstOrFail()->starts_on->format('Y-m-d'));
    }
}
