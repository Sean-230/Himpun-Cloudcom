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
use App\Models\ProkerDivisionJobdesc;
use App\Models\ProkerMeeting;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProkerOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private Organisation $org;

    private Term $term;

    private User $hodUser;

    private Membership $pjMember;

    private Proker $proker;

    private ProkerDivision $division;

    private Proker $otherProker;

    private ProkerDivision $otherDivision;

    private ProkerDivisionJobdesc $jobdesc;

    private ProkerDivisionJobdesc $otherJobdesc;

    private ProkerMeeting $meeting;

    private ProkerMeeting $otherMeeting;

    protected function setUp(): void
    {
        parent::setUp();
        $this->org = Organisation::create([
            'name' => 'SU IMT',
            'slug' => 'su-imt',
            'type' => 'himpunan',
            'faculty' => 'School of Information Technology',
        ]);

        $this->term = $this->makeTerm($this->org, '2025/2026');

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
        Membership::create([
            'user_id' => $this->hodUser->id,
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'division_id' => null,
            'jobdesc_id' => $hodJob->id,
            'status' => 'active',
        ]);

        $pjUser = User::factory()->create();
        $this->pjMember = Membership::create([
            'user_id' => $pjUser->id,
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'division_id' => $div->id,
            'jobdesc_id' => $staffJob->id,
            'status' => 'active',
        ]);

        $this->proker = $this->makeProker($this->org, $this->term, 'Proker A');
        $this->division = ProkerDivision::create(['proker_id' => $this->proker->id, 'name' => 'Div A']);
        ProkerAssignment::create([
            'proker_id' => $this->proker->id,
            'membership_id' => $this->pjMember->id,
            'role' => ProkerAssignment::ROLE_KETUPEL,
        ]);
        $this->jobdesc = ProkerDivisionJobdesc::create([
            'proker_division_id' => $this->division->id,
            'title' => 'Job A',
            'days_before' => 7,
            'done' => false,
        ]);
        $this->meeting = ProkerMeeting::create([
            'proker_id' => $this->proker->id,
            'scope' => ProkerMeeting::SCOPE_PLENO,
            'weekday' => 1,
            'starts_at' => '19:00',
        ]);

        // A second proker in the same organisation and term, owning its own nested records.
        $this->otherProker = $this->makeProker($this->org, $this->term, 'Proker B');
        $this->otherDivision = ProkerDivision::create(['proker_id' => $this->otherProker->id, 'name' => 'Div B']);
        $this->otherJobdesc = ProkerDivisionJobdesc::create([
            'proker_division_id' => $this->otherDivision->id,
            'title' => 'Job B',
            'days_before' => 3,
            'done' => false,
        ]);
        $this->otherMeeting = ProkerMeeting::create([
            'proker_id' => $this->otherProker->id,
            'scope' => ProkerMeeting::SCOPE_KOOR,
            'weekday' => 2,
            'starts_at' => '10:00',
        ]);
    }

    private function makeTerm(Organisation $org, string $name): Term
    {
        return Term::create([
            'organisation_id' => $org->id,
            'name' => $name,
            'starts_on' => '2025-08-01',
            'ends_on' => '2026-07-31',
            'is_active' => true,
        ]);
    }

    private function makeProker(Organisation $org, Term $term, string $name): Proker
    {
        return Proker::create([
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'name' => $name,
            'type' => 'new',
            'status' => ProkerStatus::Usulan->value,
            'starts_on' => now()->addMonth(),
            'ends_on' => now()->addMonth()->addDay(),
        ]);
    }

    private function newActiveMember(Organisation $org, Term $term): Membership
    {
        return Membership::create([
            'user_id' => User::factory()->create()->id,
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'status' => 'active',
        ]);
    }

    // ---- Jobdesc: toggle / delete / add -------------------------------------------------

    public function test_toggle_jobdesc_success_for_own_proker(): void
    {
        $this->actingAs($this->hodUser)
            ->postJson(route('proker.jobdesc.toggle', [$this->proker->id, $this->jobdesc->id]), ['done' => true])
            ->assertOk()
            ->assertJsonPath('done', true);

        $this->assertTrue($this->jobdesc->fresh()->done);
    }

    public function test_toggle_jobdesc_from_another_proker_returns_404(): void
    {
        $this->actingAs($this->hodUser)
            ->postJson(route('proker.jobdesc.toggle', [$this->proker->id, $this->otherJobdesc->id]), ['done' => true])
            ->assertNotFound();

        $this->assertFalse($this->otherJobdesc->fresh()->done);
    }

    public function test_delete_jobdesc_success_for_own_proker(): void
    {
        $this->actingAs($this->hodUser)
            ->deleteJson(route('proker.jobdesc.destroy', [$this->proker->id, $this->jobdesc->id]))
            ->assertOk();

        $this->assertDatabaseMissing('proker_division_jobdescs', ['id' => $this->jobdesc->id]);
    }

    public function test_delete_jobdesc_from_another_proker_returns_404(): void
    {
        $this->actingAs($this->hodUser)
            ->deleteJson(route('proker.jobdesc.destroy', [$this->proker->id, $this->otherJobdesc->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('proker_division_jobdescs', ['id' => $this->otherJobdesc->id]);
    }

    public function test_store_jobdesc_success_for_own_division(): void
    {
        $this->actingAs($this->hodUser)
            ->postJson(route('proker.jobdesc.store', [$this->proker->id, $this->division->id]), [
                'title' => 'New Job',
                'days_before' => 5,
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('proker_division_jobdescs', [
            'proker_division_id' => $this->division->id,
            'title' => 'New Job',
        ]);
    }

    public function test_store_jobdesc_into_division_of_another_proker_returns_404(): void
    {
        $this->actingAs($this->hodUser)
            ->postJson(route('proker.jobdesc.store', [$this->proker->id, $this->otherDivision->id]), [
                'title' => 'Sneaky Job',
                'days_before' => 5,
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('proker_division_jobdescs', ['title' => 'Sneaky Job']);
    }

    // ---- Meeting: add / delete ---------------------------------------------------------

    public function test_store_meeting_success_for_division_scope(): void
    {
        $this->actingAs($this->hodUser)
            ->postJson(route('proker.meeting.store', $this->proker->id), [
                'scope' => 'division',
                'proker_division_id' => $this->division->id,
                'weekday' => 3,
                'starts_at' => '18:30',
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('proker_meetings', [
            'proker_id' => $this->proker->id,
            'proker_division_id' => $this->division->id,
            'scope' => 'division',
        ]);
    }

    public function test_store_meeting_division_scope_requires_division(): void
    {
        $this->actingAs($this->hodUser)
            ->postJson(route('proker.meeting.store', $this->proker->id), [
                'scope' => 'division',
                'weekday' => 3,
                'starts_at' => '18:30',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('proker_division_id');
    }

    public function test_store_meeting_rejects_division_from_another_proker(): void
    {
        $this->actingAs($this->hodUser)
            ->postJson(route('proker.meeting.store', $this->proker->id), [
                'scope' => 'division',
                'proker_division_id' => $this->otherDivision->id,
                'weekday' => 3,
                'starts_at' => '18:30',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('proker_division_id');

        $this->assertDatabaseMissing('proker_meetings', ['proker_division_id' => $this->otherDivision->id]);
    }

    public function test_destroy_meeting_success_for_own_proker(): void
    {
        $this->actingAs($this->hodUser)
            ->deleteJson(route('proker.meeting.destroy', [$this->proker->id, $this->meeting->id]))
            ->assertOk();

        $this->assertDatabaseMissing('proker_meetings', ['id' => $this->meeting->id]);
    }

    public function test_destroy_meeting_from_another_proker_returns_404(): void
    {
        $this->actingAs($this->hodUser)
            ->deleteJson(route('proker.meeting.destroy', [$this->proker->id, $this->otherMeeting->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('proker_meetings', ['id' => $this->otherMeeting->id]);
    }

    // ---- Assignments -------------------------------------------------------------------

    public function test_assignments_store_success(): void
    {
        $member = $this->newActiveMember($this->org, $this->term);

        $this->actingAs($this->hodUser)
            ->postJson(route('proker.assignments.store', $this->proker->id), [
                'division_id' => $this->division->id,
                'assignments' => [
                    ['membership_id' => $member->id, 'role' => 'koordinator'],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('proker_assignments', [
            'proker_id' => $this->proker->id,
            'membership_id' => $member->id,
            'proker_division_id' => $this->division->id,
            'role' => 'koordinator',
        ]);
    }

    public function test_assignments_reject_division_from_another_proker(): void
    {
        $member = $this->newActiveMember($this->org, $this->term);

        $this->actingAs($this->hodUser)
            ->postJson(route('proker.assignments.store', $this->proker->id), [
                'division_id' => $this->otherDivision->id,
                'assignments' => [
                    ['membership_id' => $member->id, 'role' => 'member'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('division_id');

        $this->assertDatabaseMissing('proker_assignments', ['membership_id' => $member->id]);
    }

    public function test_assignments_reject_member_from_another_organisation(): void
    {
        $otherOrg = Organisation::create([
            'name' => 'Other Org',
            'slug' => 'other-org',
            'type' => 'himpunan',
            'faculty' => 'Elsewhere',
        ]);
        $otherOrgTerm = $this->makeTerm($otherOrg, '2025/2026');
        $outsider = $this->newActiveMember($otherOrg, $otherOrgTerm);

        $this->actingAs($this->hodUser)
            ->postJson(route('proker.assignments.store', $this->proker->id), [
                'division_id' => $this->division->id,
                'assignments' => [
                    ['membership_id' => $outsider->id, 'role' => 'member'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignments.0.membership_id');
    }

    public function test_assignments_reject_member_from_another_term(): void
    {
        $oldTerm = $this->makeTerm($this->org, '2024/2025');
        $oldMember = $this->newActiveMember($this->org, $oldTerm);

        $this->actingAs($this->hodUser)
            ->postJson(route('proker.assignments.store', $this->proker->id), [
                'division_id' => $this->division->id,
                'assignments' => [
                    ['membership_id' => $oldMember->id, 'role' => 'member'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignments.0.membership_id');
    }

    public function test_assignments_reject_same_person_listed_twice(): void
    {
        $member = $this->newActiveMember($this->org, $this->term);
        $existing = ProkerAssignment::create([
            'proker_id' => $this->proker->id,
            'membership_id' => $member->id,
            'proker_division_id' => $this->division->id,
            'role' => 'member',
        ]);

        $this->actingAs($this->hodUser)
            ->postJson(route('proker.assignments.store', $this->proker->id), [
                'division_id' => $this->division->id,
                'assignments' => [
                    ['membership_id' => $member->id, 'role' => 'koordinator'],
                    ['membership_id' => $member->id, 'role' => 'member'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignments');

        // Rejected request must not have deleted the existing row.
        $this->assertDatabaseHas('proker_assignments', ['id' => $existing->id]);
    }

    public function test_assignments_reject_pj_being_given_division_role(): void
    {
        $this->actingAs($this->hodUser)
            ->postJson(route('proker.assignments.store', $this->proker->id), [
                'division_id' => $this->division->id,
                'assignments' => [
                    ['membership_id' => $this->pjMember->id, 'role' => 'koordinator'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignments');

        $this->assertDatabaseHas('proker_assignments', [
            'proker_id' => $this->proker->id,
            'membership_id' => $this->pjMember->id,
            'role' => ProkerAssignment::ROLE_KETUPEL,
        ]);
    }

    public function test_assignments_reject_person_with_role_in_another_division(): void
    {
        $member = $this->newActiveMember($this->org, $this->term);
        $otherDiv = ProkerDivision::create(['proker_id' => $this->proker->id, 'name' => 'Div C']);
        $existing = ProkerAssignment::create([
            'proker_id' => $this->proker->id,
            'membership_id' => $member->id,
            'proker_division_id' => $otherDiv->id,
            'role' => 'koordinator',
        ]);

        $this->actingAs($this->hodUser)
            ->postJson(route('proker.assignments.store', $this->proker->id), [
                'division_id' => $this->division->id,
                'assignments' => [
                    ['membership_id' => $member->id, 'role' => 'member'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignments');

        $this->assertDatabaseHas('proker_assignments', ['id' => $existing->id, 'proker_division_id' => $otherDiv->id]);
    }

    public function test_assignments_reject_person_who_is_already_in_another_proker_role_in_same_proker_ketupel(): void
    {
        $member = $this->newActiveMember($this->org, $this->term);
        $existing = ProkerAssignment::create([
            'proker_id' => $this->proker->id,
            'membership_id' => $member->id,
            'role' => ProkerAssignment::ROLE_KETUPEL,
        ]);

        $this->actingAs($this->hodUser)
            ->postJson(route('proker.assignments.store', $this->proker->id), [
                'division_id' => $this->division->id,
                'assignments' => [
                    ['membership_id' => $member->id, 'role' => 'member'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignments');

        $this->assertDatabaseHas('proker_assignments', ['id' => $existing->id, 'role' => ProkerAssignment::ROLE_KETUPEL]);
    }
}
