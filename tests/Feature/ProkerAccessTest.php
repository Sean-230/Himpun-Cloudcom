<?php

namespace Tests\Feature;

use App\Enums\ProkerStatus;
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
use App\Support\ProkerAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Proker list and detail per role (docs/pembagian-tugas.md 3.6).
 * Only the cases not already covered by RoleAccessTest, ProkerShowTest, ProkerDetailTest and ProkerOwnershipTest live here.
 */
class ProkerAccessTest extends TestCase
{
    use RefreshDatabase;

    private Organisation $org;

    private Term $term;

    private Proker $running;

    private Proker $usulan;

    private Proker $finished;

    private ProkerDivision $runningTech;

    private ProkerDivision $runningEvent;

    private User $hod;

    private User $koordinator;

    private User $member;

    private User $unrelated;

    private User $usulanMember;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Organisation::create(['name' => 'SU IMT', 'slug' => 'su-imt', 'type' => 'himpunan']);
        $this->term = Term::create([
            'organisation_id' => $this->org->id,
            'name' => '2025/2026',
            'is_active' => true,
            'starts_on' => '2025-08-01',
            'ends_on' => '2026-07-31',
        ]);

        $hodJob = $this->jobdesc('President', 'hod');
        $koorJob = $this->jobdesc('Koordinator', 'koordinator');
        $staffJob = $this->jobdesc('Staff', 'staff');

        $this->running = $this->makeProker('Proker Berjalan', ProkerStatus::Berjalan);
        $this->usulan = $this->makeProker('Proker Usulan', ProkerStatus::Usulan);
        $this->finished = $this->makeProker('Proker Selesai', ProkerStatus::Selesai);

        $this->runningTech = ProkerDivision::create(['proker_id' => $this->running->id, 'name' => 'Tech']);
        $this->runningEvent = ProkerDivision::create(['proker_id' => $this->running->id, 'name' => 'Event']);
        $usulanTech = ProkerDivision::create(['proker_id' => $this->usulan->id, 'name' => 'Tech']);
        $finishedTech = ProkerDivision::create(['proker_id' => $this->finished->id, 'name' => 'Tech']);

        $this->hod = $this->makeUser('Ketua HOD', $hodJob);
        $this->koordinator = $this->makeUser('Koor Tech', $koorJob);
        $this->member = $this->makeUser('Anggota Event', $staffJob);
        $this->unrelated = $this->makeUser('Orang Luar', $staffJob);
        $this->usulanMember = $this->makeUser('Anggota Usulan', $staffJob);

        // The koordinator works in the running and the finished proker, but not the proposal.
        $this->assign($this->koordinator, $this->running, $this->runningTech, ProkerAssignment::ROLE_KOORDINATOR);
        $this->assign($this->koordinator, $this->finished, $finishedTech, ProkerAssignment::ROLE_KOORDINATOR);
        $this->assign($this->member, $this->running, $this->runningEvent, ProkerAssignment::ROLE_MEMBER);
        $this->assign($this->usulanMember, $this->usulan, $usulanTech, ProkerAssignment::ROLE_MEMBER);
    }

    private function jobdesc(string $title, string $level): Jobdesc
    {
        return Jobdesc::create([
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'title' => $title,
            'level' => $level,
        ]);
    }

    private function makeProker(string $name, ProkerStatus $status): Proker
    {
        return Proker::create([
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'name' => $name,
            'type' => 'new',
            'status' => $status,
            'starts_on' => now()->addMonth(),
            'ends_on' => now()->addMonths(2),
        ]);
    }

    private function makeUser(string $name, Jobdesc $jobdesc): User
    {
        $user = User::factory()->create(['name' => $name]);
        Membership::create([
            'user_id' => $user->id,
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'jobdesc_id' => $jobdesc->id,
            'status' => 'active',
        ]);

        return $user;
    }

    private function assign(User $user, Proker $proker, ProkerDivision $division, string $role): void
    {
        ProkerAssignment::create([
            'proker_id' => $proker->id,
            'membership_id' => Membership::where('user_id', $user->id)->value('id'),
            'proker_division_id' => $division->id,
            'role' => $role,
        ]);
    }

    /** @return list<string> */
    private function listedNames(string $who): array
    {
        $response = $this->actingAs($this->{$who})->withoutVite()->get('/proker')->assertOk();

        return $response->viewData('prokers')->pluck('name')->sort()->values()->all();
    }

    // ---- /proker list -------------------------------------------------------------------

    public function test_hod_list_shows_every_proker_that_is_not_finished(): void
    {
        $this->assertSame(['Proker Berjalan', 'Proker Usulan'], $this->listedNames('hod'));
    }

    public function test_koordinator_list_shows_only_the_prokers_they_work_in(): void
    {
        $this->assertSame(['Proker Berjalan', 'Proker Selesai'], $this->listedNames('koordinator'));
    }

    public function test_member_list_shows_only_their_running_proker(): void
    {
        $this->assertSame(['Proker Berjalan'], $this->listedNames('member'));
    }

    public function test_unrelated_user_gets_an_empty_list(): void
    {
        $this->assertSame([], $this->listedNames('unrelated'));
    }

    // ---- /proker/{id} detail ------------------------------------------------------------

    public function test_hod_opens_every_proker_and_may_edit(): void
    {
        foreach ([$this->running, $this->usulan, $this->finished] as $proker) {
            $this->actingAs($this->hod)->withoutVite()
                ->get('/proker/'.$proker->id)
                ->assertOk()
                ->assertViewHas('canEdit', true);
        }
    }

    public function test_koordinator_opens_their_prokers_read_only(): void
    {
        foreach ([$this->running, $this->finished] as $proker) {
            $this->actingAs($this->koordinator)->withoutVite()
                ->get('/proker/'.$proker->id)
                ->assertOk()
                ->assertViewHas('canEdit', false);
        }
    }

    public function test_koordinator_cannot_open_a_proker_they_are_not_in(): void
    {
        $this->actingAs($this->koordinator)->withoutVite()
            ->get('/proker/'.$this->usulan->id)
            ->assertForbidden();
    }

    public function test_member_opens_their_running_proker_read_only(): void
    {
        $this->actingAs($this->member)->withoutVite()
            ->get('/proker/'.$this->running->id)
            ->assertOk()
            ->assertViewHas('canEdit', false);
    }

    public function test_member_cannot_open_prokers_they_are_not_in(): void
    {
        foreach ([$this->usulan, $this->finished] as $proker) {
            $this->actingAs($this->member)->withoutVite()
                ->get('/proker/'.$proker->id)
                ->assertForbidden();
        }
    }

    public function test_unrelated_user_cannot_open_any_proker(): void
    {
        $this->actingAs($this->unrelated)->withoutVite()
            ->get('/proker/'.$this->running->id)
            ->assertForbidden();
    }

    public function test_unknown_proker_is_not_found(): void
    {
        $this->actingAs($this->hod)->withoutVite()
            ->get('/proker/999999')
            ->assertNotFound();
    }

    // ---- Jobdesc & meeting writes are HOD only ------------------------------------------

    /** @return array<string, array{0: string}> */
    public static function nonHodUsers(): array
    {
        return [
            'koordinator' => ['koordinator'],
            'member' => ['member'],
            'unrelated user' => ['unrelated'],
        ];
    }

    #[DataProvider('nonHodUsers')]
    public function test_non_hod_cannot_tick_add_or_delete_jobdescs(string $who): void
    {
        $division = ProkerDivision::create(['proker_id' => $this->running->id, 'name' => 'Dokumentasi']);
        $jobdesc = ProkerDivisionJobdesc::create([
            'proker_division_id' => $division->id,
            'title' => 'Sewa kamera',
            'days_before' => 7,
            'done' => false,
        ]);

        $this->actingAs($this->{$who})
            ->postJson(route('proker.jobdesc.toggle', [$this->running->id, $jobdesc->id]), ['done' => true])
            ->assertForbidden();

        $this->actingAs($this->{$who})
            ->postJson(route('proker.jobdesc.store', [$this->running->id, $division->id]), [
                'title' => 'Jobdesc baru',
                'days_before' => 3,
            ])
            ->assertForbidden();

        $this->actingAs($this->{$who})
            ->deleteJson(route('proker.jobdesc.destroy', [$this->running->id, $jobdesc->id]))
            ->assertForbidden();

        $this->assertFalse($jobdesc->fresh()->done);
        $this->assertDatabaseHas('proker_division_jobdescs', ['id' => $jobdesc->id]);
        $this->assertDatabaseMissing('proker_division_jobdescs', ['title' => 'Jobdesc baru']);
    }

    #[DataProvider('nonHodUsers')]
    public function test_non_hod_cannot_add_or_delete_meetings(string $who): void
    {
        $meeting = ProkerMeeting::create([
            'proker_id' => $this->running->id,
            'scope' => ProkerMeeting::SCOPE_PLENO,
            'weekday' => 1,
            'starts_at' => '19:00',
        ]);

        $this->actingAs($this->{$who})
            ->postJson(route('proker.meeting.store', $this->running->id), [
                'scope' => 'pleno',
                'weekday' => 2,
                'starts_at' => '18:00',
            ])
            ->assertForbidden();

        $this->actingAs($this->{$who})
            ->deleteJson(route('proker.meeting.destroy', [$this->running->id, $meeting->id]))
            ->assertForbidden();

        $this->assertDatabaseHas('proker_meetings', ['id' => $meeting->id]);
        $this->assertSame(1, ProkerMeeting::where('proker_id', $this->running->id)->count());
    }

    // ---- ProkerAccess::summaryForUser() -------------------------------------------------

    public function test_summary_splits_active_and_past_prokers(): void
    {
        $summary = ProkerAccess::summaryForUser($this->koordinator);

        $this->assertSame(['Proker Berjalan'], $summary['active']->map(fn ($a) => $a->proker->name)->values()->all());
        $this->assertSame(['Proker Selesai'], $summary['past']->map(fn ($a) => $a->proker->name)->values()->all());
    }

    public function test_summary_counts_a_proposal_as_active_and_carries_division_and_role(): void
    {
        $summary = ProkerAccess::summaryForUser($this->usulanMember);

        $this->assertCount(1, $summary['active']);
        $this->assertCount(0, $summary['past']);

        $assignment = $summary['active']->first();
        $this->assertSame('Proker Usulan', $assignment->proker->name);
        $this->assertSame('Tech', $assignment->prokerDivision->name);
        $this->assertSame(ProkerAssignment::ROLE_MEMBER, $assignment->role);
    }

    public function test_summary_is_empty_for_a_user_without_assignments(): void
    {
        $summary = ProkerAccess::summaryForUser($this->unrelated);

        $this->assertCount(0, $summary['active']);
        $this->assertCount(0, $summary['past']);
    }
}
