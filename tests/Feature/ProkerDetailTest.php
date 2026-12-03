<?php

namespace Tests\Feature;

use App\Enums\ProkerStatus;
use App\Models\Division;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\Term;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProkerDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = Organisation::create([
            'name' => 'SU IMT',
            'slug' => 'su-imt',
            'type' => 'himpunan',
            'faculty' => 'School of Information Technology',
        ]);

        $this->term = Term::create([
            'organisation_id' => $this->org->id,
            'name' => '2025/2026',
            'starts_on' => '2025-08-01',
            'ends_on' => '2026-07-31',
            'is_active' => true,
        ]);

        $div = Division::create([
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'name' => 'Tech',
        ]);

        $hodJob = Jobdesc::create([
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'division_id' => null,
            'title' => 'President',
            'level' => 'hod',
        ]);

        $staffJob = Jobdesc::create([
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'division_id' => $div->id,
            'title' => 'Staff',
            'level' => 'staff',
        ]);
        
        $this->hodUser = User::factory()->create();
        $this->hodMember = Membership::create([
            'user_id' => $this->hodUser->id,
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'division_id' => null,
            'jobdesc_id' => $hodJob->id,
            'status' => 'active'
        ]);

        $this->pjUser = User::factory()->create();
        $this->pjMember = Membership::create([
            'user_id' => $this->pjUser->id,
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'division_id' => $div->id,
            'jobdesc_id' => $staffJob->id,
            'status' => 'active'
        ]);

        $this->proker = Proker::create([
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'name' => 'Test Proker',
            'type' => 'new',
            'status' => ProkerStatus::Usulan->value,
            'starts_on' => now()->addMonth(),
            'ends_on' => now()->addMonth()->addDay(),
        ]);
        
        $this->division = ProkerDivision::create([
            'proker_id' => $this->proker->id,
            'name' => 'Test Div'
        ]);
        
        ProkerAssignment::create([
            'proker_id' => $this->proker->id,
            'membership_id' => $this->pjMember->id,
            'role' => 'pj'
        ]);
    }

    public function test_hod_can_update_status()
    {
        $this->actingAs($this->hodUser)
            ->patch(route('proker.status.update', $this->proker->id), ['status' => 'Pembentukan panitia'])
            ->assertRedirect();

        $this->assertEquals('Pembentukan panitia', $this->proker->fresh()->status->value);
    }

    public function test_pj_cannot_update_status()
    {
        $this->actingAs($this->pjUser)
            ->patch(route('proker.status.update', $this->proker->id), ['status' => 'Pembentukan panitia'])
            ->assertStatus(403);
    }

    public function test_hod_can_manage_assignments()
    {
        $user = User::factory()->create();
        $m = Membership::create([
            'user_id' => $user->id,
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'status' => 'active'
        ]);
        
        $this->actingAs($this->hodUser)
            ->postJson(route('proker.assignments.store', $this->proker->id), [
                'division_id' => $this->division->id,
                'assignments' => [
                    ['membership_id' => $m->id, 'role' => 'koordinator']
                ]
            ])
            ->assertOk();

        $this->assertDatabaseHas('proker_assignments', [
            'proker_id' => $this->proker->id,
            'membership_id' => $m->id,
            'role' => 'koordinator'
        ]);
    }

    public function test_hod_can_manage_jobdescs()
    {
        $this->actingAs($this->hodUser)
            ->postJson(route('proker.jobdesc.store', [$this->proker->id, $this->division->id]), [
                'title' => 'Test Job',
                'days_before' => 7
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('proker_division_jobdescs', ['title' => 'Test Job']);
    }

    public function test_pj_cannot_manage_jobdescs()
    {
        $this->actingAs($this->pjUser)
            ->postJson(route('proker.jobdesc.store', [$this->proker->id, $this->division->id]), [
                'title' => 'Test Job',
                'days_before' => 7
            ])
            ->assertStatus(403);
    }
}
