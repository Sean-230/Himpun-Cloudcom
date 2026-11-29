<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\DivisionRequest;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DivisionRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $term;
    protected $proker;
    protected $fromDiv;
    protected $toDiv;

    protected function setUp(): void
    {
        parent::setUp();

        $org = Organisation::create([
            'name' => 'SU IMT',
            'slug' => 'su-imt',
            'type' => 'himpunan',
        ]);

        $this->term = Term::create([
            'organisation_id' => $org->id,
            'name' => '2025/2026',
            'is_active' => true,
            'starts_on' => now(),
            'ends_on' => now()->addYear(),
        ]);

        $this->user = User::factory()->create();
        
        $jobdesc = Jobdesc::create([
            'organisation_id' => $org->id,
            'title' => 'Koordinator',
            'level' => 'koordinator',
        ]);

        $membership = Membership::create([
            'user_id' => $this->user->id,
            'organisation_id' => $org->id,
            'term_id' => $this->term->id,
            'jobdesc_id' => $jobdesc->id,
            'status' => 'active',
        ]);

        $this->proker = Proker::create([
            'organisation_id' => $org->id,
            'term_id' => $this->term->id,
            'name' => 'Test Proker',
            'type' => 'new',
            'status' => 'Berjalan',
            'starts_on' => now(),
            'ends_on' => now()->addDay(),
        ]);

        $this->fromDiv = ProkerDivision::create([
            'proker_id' => $this->proker->id,
            'name' => 'From Division',
        ]);

        $this->toDiv = ProkerDivision::create([
            'proker_id' => $this->proker->id,
            'name' => 'To Division',
        ]);

        ProkerAssignment::create([
            'proker_id' => $this->proker->id,
            'membership_id' => $membership->id,
            'proker_division_id' => $this->fromDiv->id,
            'role' => ProkerAssignment::ROLE_KOORDINATOR,
        ]);

        // Create receiver
        $receiverUser = User::factory()->create();
        $receiverMembership = Membership::create([
            'user_id' => $receiverUser->id,
            'organisation_id' => $org->id,
            'term_id' => $this->term->id,
            'jobdesc_id' => $jobdesc->id,
            'status' => 'active',
        ]);

        ProkerAssignment::create([
            'proker_id' => $this->proker->id,
            'membership_id' => $receiverMembership->id,
            'proker_division_id' => $this->toDiv->id,
            'role' => ProkerAssignment::ROLE_KOORDINATOR,
        ]);
    }

    public function test_user_can_send_division_request()
    {
        $this->actingAs($this->user);

        $response = $this->post(route('request.store'), [
            'proker_id' => $this->proker->id,
            'from_proker_division_id' => $this->fromDiv->id,
            'to_proker_division_id' => $this->toDiv->id,
            'title' => 'Test Request',
            'note' => 'Test Note',
            'due_on' => now()->addDays(3)->format('Y-m-d'),
        ]);

        $response->assertRedirect(route('request.index'));
        $this->assertDatabaseHas('division_requests', [
            'title' => 'Test Request',
            'from_user_id' => $this->user->id,
            'status' => DivisionRequest::STATUS_MENUNGGU,
        ]);
    }

    public function test_receiver_can_update_status()
    {
        $request = DivisionRequest::create([
            'proker_id' => $this->proker->id,
            'from_proker_division_id' => $this->fromDiv->id,
            'to_proker_division_id' => $this->toDiv->id,
            'from_user_id' => User::factory()->create()->id,
            'to_user_id' => $this->user->id,
            'title' => 'Test Request',
            'due_on' => now()->addDays(3),
            'status' => DivisionRequest::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->user);

        $response = $this->patch(route('request.update-status', $request), [
            'status' => DivisionRequest::STATUS_DIPROSES,
        ]);

        $response->assertRedirect(route('request.index'));
        $this->assertEquals(DivisionRequest::STATUS_DIPROSES, $request->fresh()->status);
    }

    public function test_only_receiver_can_update_status()
    {
        $otherUser = User::factory()->create();
        $request = DivisionRequest::create([
            'proker_id' => $this->proker->id,
            'from_proker_division_id' => $this->fromDiv->id,
            'to_proker_division_id' => $this->toDiv->id,
            'from_user_id' => $this->user->id,
            'to_user_id' => User::factory()->create()->id, // addressed to someone else
            'title' => 'Test Request',
            'due_on' => now()->addDays(3),
            'status' => DivisionRequest::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->user);

        $response = $this->patch(route('request.update-status', $request), [
            'status' => DivisionRequest::STATUS_DIPROSES,
        ]);

        $response->assertStatus(403);
    }
}
