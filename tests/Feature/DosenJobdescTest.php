<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\Jobdesc;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenJobdescTest extends TestCase
{
    use RefreshDatabase;

    private User $dosen;

    private Term $term;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(OrganisationSeeder::class);
        $this->term = Term::where('is_active', true)->firstOrFail();
        $this->dosen = User::factory()->create();
        $this->term->organisation->update(['advisor_user_id' => $this->dosen->id]);
        $this->withoutVite();
        $this->actingAs($this->dosen);
    }

    public function test_a_new_division_can_take_students_right_away(): void
    {
        $this->post("/dosen/periode/{$this->term->id}/divisi", ['name' => 'Riset'])->assertSessionHasNoErrors();
        $division = Division::where('name', 'Riset')->firstOrFail();

        $this->assertSame(['Koordinator' => 'koordinator', 'Anggota' => 'staff'], $division->jobdescs()->orderBy('id')->pluck('level', 'title')->all());

        $this->post("/dosen/periode/{$this->term->id}/mahasiswa", [
            'name' => 'Budi', 'nim' => 'X1', 'email' => 'budi@example.com',
            'division_id' => $division->id, 'jobdesc_id' => $division->jobdescs()->first()->id,
        ])->assertSessionHasNoErrors();
    }

    public function test_advisor_adds_a_title_and_changes_its_level(): void
    {
        $this->post("/dosen/periode/{$this->term->id}/jabatan", ['title' => 'Treasurer', 'level' => 'hod'])->assertSessionHasNoErrors();
        $job = Jobdesc::where('title', 'Treasurer')->firstOrFail();
        $this->assertNull($job->division_id);

        $this->patch("/dosen/periode/{$this->term->id}/jabatan/{$job->id}", ['title' => 'Bendahara Umum', 'level' => 'koordinator'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('jobdescs', ['id' => $job->id, 'title' => 'Bendahara Umum', 'level' => 'koordinator']);

        $this->patch("/dosen/periode/{$this->term->id}/jabatan/{$job->id}", ['title' => 'x', 'level' => 'raja'])->assertSessionHasErrors('level');
        $this->get('/dosen')->assertOk()->assertSee('Jabatan dan level')->assertSee('Bendahara Umum');
    }

    public function test_titles_outside_the_period_or_by_others_are_refused(): void
    {
        $other = Term::create(['organisation_id' => $this->term->organisation_id, 'name' => '30/31', 'starts_on' => '2030-01-01', 'ends_on' => '2030-12-31']);
        $job = Jobdesc::where('term_id', $this->term->id)->firstOrFail();
        $division = Division::where('term_id', $this->term->id)->firstOrFail();

        $this->patch("/dosen/periode/{$other->id}/jabatan/{$job->id}", ['title' => 'x', 'level' => 'hod'])->assertNotFound();
        $this->post("/dosen/periode/{$other->id}/jabatan", ['title' => 'x', 'level' => 'hod', 'division_id' => $division->id])->assertSessionHasErrors('division_id');

        $this->actingAs(User::factory()->create())
            ->post("/dosen/periode/{$this->term->id}/jabatan", ['title' => 'x', 'level' => 'hod'])->assertForbidden();
    }
}
