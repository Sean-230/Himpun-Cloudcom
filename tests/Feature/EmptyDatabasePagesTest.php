<?php

namespace Tests\Feature;

use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A HOD is the only person in the database: no other members, no divisions, no prokers.
 * The pages must still load, with the proker catalogue from config/proker.php on the create form.
 */
class EmptyDatabasePagesTest extends TestCase
{
    use RefreshDatabase;

    private function hodOnAnEmptyDatabase(): User
    {
        $org = Organisation::create([
            'name' => 'SU IMT', 'slug' => 'su-imt', 'type' => 'himpunan', 'faculty' => 'School of Information Technology',
        ]);
        $term = Term::create([
            'organisation_id' => $org->id, 'name' => '2025/2026', 'starts_on' => '2025-08-01', 'ends_on' => '2026-07-31', 'is_active' => true,
        ]);
        $jobdesc = Jobdesc::create([
            'organisation_id' => $org->id, 'term_id' => $term->id, 'division_id' => null, 'title' => 'Ketua', 'level' => 'hod',
        ]);

        $hod = User::factory()->create();
        Membership::create([
            'user_id' => $hod->id, 'organisation_id' => $org->id, 'term_id' => $term->id,
            'division_id' => null, 'jobdesc_id' => $jobdesc->id, 'status' => 'active',
        ]);

        return $hod;
    }

    public function test_the_proker_form_loads_with_no_members_and_shows_the_catalogue(): void
    {
        $hod = $this->hodOnAnEmptyDatabase();

        $this->actingAs($hod)->withoutVite()->get('/proker/baru')
            ->assertOk()
            ->assertSee('Buat proker')
            ->assertSee('People Relation')
            ->assertSee('Sistem QR check-in')
            ->assertSee('Booking venue dan izin penggunaan');
    }

    public function test_the_division_request_page_loads_with_no_divisions(): void
    {
        $hod = $this->hodOnAnEmptyDatabase();

        $this->actingAs($hod)->withoutVite()->get('/request-divisi')
            ->assertOk()
            ->assertDontSee('Buat request baru');
    }
}
