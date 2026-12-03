<?php

namespace Tests\Feature;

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
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class RequestUiTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    private User $sender;

    private User $receiver;

    private ProkerDivision $fromDiv;

    private ProkerDivision $toDiv;

    private Proker $proker;

    protected function setUp(): void
    {
        parent::setUp();

        $org = Organisation::create(['name' => 'SU IMT', 'slug' => 'su-imt', 'type' => 'himpunan']);
        $term = Term::create([
            'organisation_id' => $org->id,
            'name' => '2025/2026',
            'is_active' => true,
            'starts_on' => now(),
            'ends_on' => now()->addYear(),
        ]);
        $jobdesc = Jobdesc::create(['organisation_id' => $org->id, 'title' => 'Koordinator', 'level' => 'koordinator']);

        $this->proker = Proker::create([
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'name' => 'Test Proker',
            'type' => 'new',
            'status' => 'Berjalan',
            'starts_on' => now(),
            'ends_on' => now()->addDay(),
        ]);

        $this->fromDiv = ProkerDivision::create(['proker_id' => $this->proker->id, 'name' => 'From Division']);
        $this->toDiv = ProkerDivision::create(['proker_id' => $this->proker->id, 'name' => 'To Division']);

        $this->sender = $this->koordinatorIn($org, $term, $jobdesc, $this->fromDiv);
        $this->receiver = $this->koordinatorIn($org, $term, $jobdesc, $this->toDiv);

        // A division in another proker must never reach this page's client-side data.
        $other = Proker::create([
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'name' => 'Other Proker',
            'type' => 'new',
            'status' => 'Berjalan',
            'starts_on' => now(),
            'ends_on' => now()->addDay(),
        ]);
        ProkerDivision::create(['proker_id' => $other->id, 'name' => 'Secret Division']);
    }

    private function koordinatorIn(Organisation $org, Term $term, Jobdesc $jobdesc, ProkerDivision $division): User
    {
        $user = User::factory()->create();
        $membership = Membership::create([
            'user_id' => $user->id,
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'jobdesc_id' => $jobdesc->id,
            'status' => 'active',
        ]);
        ProkerAssignment::create([
            'proker_id' => $division->proker_id,
            'membership_id' => $membership->id,
            'proker_division_id' => $division->id,
            'role' => ProkerAssignment::ROLE_KOORDINATOR,
        ]);

        return $user;
    }

    private function requestTo(User $to, string $status, string $title): DivisionRequest
    {
        return DivisionRequest::create([
            'proker_id' => $this->proker->id,
            'from_proker_division_id' => $this->fromDiv->id,
            'to_proker_division_id' => $this->toDiv->id,
            'from_user_id' => $this->sender->id,
            'to_user_id' => $to->id,
            'title' => $title,
            'due_on' => now()->addDays(3),
            'status' => $status,
        ]);
    }

    public function test_hod_page_has_no_create_button_or_modal(): void
    {
        $this->actingAsRole('hod');

        $this->get(route('request.index'))
            ->assertOk()
            ->assertDontSee('Buat request baru')
            ->assertDontSee('Kirim Request')
            ->assertDontSee('Buat request ke divisi lain');
    }

    public function test_koordinator_page_has_create_button_and_modal(): void
    {
        $this->actingAs($this->sender);

        $this->get(route('request.index'))
            ->assertOk()
            ->assertSee('Buat request baru')
            ->assertSee('Kirim Request')
            ->assertDontSee('Secret Division')
            ->assertDontSee('$focus');
    }

    public function test_sidebar_badge_counts_only_pending_requests_addressed_to_the_user(): void
    {
        $this->requestTo($this->receiver, DivisionRequest::STATUS_MENUNGGU, 'Pending satu');
        $this->requestTo($this->receiver, DivisionRequest::STATUS_MENUNGGU, 'Pending dua');
        $this->requestTo($this->receiver, DivisionRequest::STATUS_DIPROSES, 'Sedang jalan');
        $this->requestTo($this->sender, DivisionRequest::STATUS_MENUNGGU, 'Untuk pengirim');

        $this->actingAs($this->receiver);

        $this->assertSame(2, DivisionRequest::pendingCountFor([]));
        $this->get(route('request.index'))->assertOk()->assertSee('tabular-nums">2</span>', false);
    }

    public function test_pending_count_is_zero_for_guests(): void
    {
        $this->requestTo($this->receiver, DivisionRequest::STATUS_MENUNGGU, 'Pending');

        $this->assertSame(0, DivisionRequest::pendingCountFor([]));
    }
}
