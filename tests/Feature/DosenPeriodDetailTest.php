<?php

namespace Tests\Feature;

use App\Models\DivisionRequest;
use App\Models\Proker;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Database\Seeders\RequestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenPeriodDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $dosen;

    private Term $term;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, ProkerSeeder::class, RequestSeeder::class]);
        $this->term = Term::where('is_active', true)->firstOrFail();
        $this->dosen = User::factory()->create();
        $this->term->organisation->update(['advisor_user_id' => $this->dosen->id]);
        $this->withoutVite();
    }

    public function test_advisor_sees_prokers_members_progress_and_tickets(): void
    {
        $proker = Proker::with('assignments.membership.user', 'divisions.jobdescs')->where('name', 'Techfest UC 2026')->firstOrFail();
        $ticket = DivisionRequest::firstOrFail();
        $jobs = $proker->divisions->flatMap->jobdescs;

        $response = $this->actingAs($this->dosen)->get('/dosen/periode/'.$this->term->id)->assertOk();

        $response->assertSee('Techfest UC 2026')
            ->assertSee($proker->assignments->first()->membership->user->name)
            ->assertSee($jobs->where('done', true)->count().' dari '.$jobs->count().' jobdesc selesai')
            ->assertSee($ticket->title);

        // A removed student keeps their name on the ticket.
        $sender = $ticket->fromUser;
        $sender->delete();
        $this->get('/dosen/periode/'.$this->term->id)->assertOk()->assertSee($sender->name);
    }

    public function test_only_the_advisor_of_that_organisation_may_open_it(): void
    {
        $this->get('/dosen/periode/'.$this->term->id)->assertRedirect(route('login'));

        $hod = User::where('name', 'Michelle Wijaya')->firstOrFail();
        $this->actingAs($hod)->get('/dosen/periode/'.$this->term->id)->assertForbidden();

        $other = $this->term->organisation->replicate();
        $other->fill(['slug' => 'lain', 'advisor_user_id' => null])->save();
        $otherTerm = $this->term->replicate();
        $otherTerm->fill(['organisation_id' => $other->id])->save();
        $this->actingAs($this->dosen)->get('/dosen/periode/'.$otherTerm->id)->assertNotFound();
    }
}
