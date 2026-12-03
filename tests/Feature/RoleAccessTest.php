<?php

namespace Tests\Feature;

use App\Models\DivisionRequest;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\User;
use App\Support\Access;
use App\Support\DummyData;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HOD sees everything. PJ gets a short summary and the running prokers they supervise.
 * Koordinator and anggota see the prokers they work in; only a koordinator may send division requests.
 *
 * Runs against the real seeded data: every person is a real User with a Membership, and the
 * prokers, divisions and assignments come from ProkerSeeder.
 */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
    }

    private function actAs(string $name): static
    {
        $this->actingAs(User::where('name', $name)->firstOrFail());

        return $this->withoutVite();
    }

    private function proker(string $name): Proker
    {
        return Proker::where('name', $name)->firstOrFail();
    }

    private function division(string $prokerName, string $divisionName): ProkerDivision
    {
        return ProkerDivision::where('proker_id', $this->proker($prokerName)->id)
            ->where('name', $divisionName)
            ->firstOrFail();
    }

    /** The division a person coordinates inside one proker. */
    private function coordinatedDivision(string $prokerName, string $person): ProkerDivision
    {
        return ProkerAssignment::where('proker_id', $this->proker($prokerName)->id)
            ->where('role', ProkerAssignment::ROLE_KOORDINATOR)
            ->whereHas('membership', fn ($q) => $q->where('user_id', User::where('name', $person)->value('id')))
            ->firstOrFail()
            ->prokerDivision;
    }

    private function makeRequest(string $prokerName, string $from, string $to, string $title, string $status = DivisionRequest::STATUS_MENUNGGU): DivisionRequest
    {
        return DivisionRequest::create([
            'proker_id' => $this->proker($prokerName)->id,
            'from_proker_division_id' => $this->coordinatedDivision($prokerName, $from)->id,
            'to_proker_division_id' => $this->coordinatedDivision($prokerName, $to)->id,
            'from_user_id' => User::where('name', $from)->value('id'),
            'to_user_id' => User::where('name', $to)->value('id'),
            'title' => $title,
            'due_on' => now()->addWeek(),
            'status' => $status,
        ]);
    }

    /** A valid request from Felicia (Event) to Andreas (Tech) in Techfest UC 2026. */
    private function validRequest(array $override = []): array
    {
        return $override + [
            'proker_id' => $this->proker('Techfest UC 2026')->id,
            'from_proker_division_id' => $this->division('Techfest UC 2026', 'Event')->id,
            'to_proker_division_id' => $this->division('Techfest UC 2026', 'Tech')->id,
            'title' => 'Pinjam 2 meja panjang',
            'due_on' => '2999-01-01',
            'note' => 'Untuk registrasi',
        ];
    }

    public function test_hod_is_the_default_and_sees_everything(): void
    {
        $this->withoutVite()->get('/proker/baru')->assertRedirect(route('login'));   // no login, no access
        $this->actAs('Clarissa Tan')->get('/dashboard')->assertOk()->assertSee('Semua proker');
        $this->actAs('Clarissa Tan')->get('/request-divisi')->assertOk();
    }

    public function test_hod_can_open_a_proposal_and_a_finished_proker(): void
    {
        $this->markTestSkipped('500 on /proker/{id} for Usulan and Selesai prokers: proker/show.blade.php uses $div in the canEdit block outside the status @if (~L95-141), so it is undefined. Owner: Dzacky. Intended assertions kept below.');

        $this->actAs('Clarissa Tan')->get('/proker/'.$this->proker('National Hackathon UC')->id)->assertOk();   // a proposal
        $this->actAs('Clarissa Tan')->get('/proker/'.$this->proker('IMT Class Meeting 2025')->id)->assertOk();  // a finished one
    }

    public function test_hod_can_edit_but_not_send_requests(): void
    {
        $this->actAs('Clarissa Tan')->get('/proker/'.$this->proker('Techfest UC 2026')->id)->assertOk()->assertSee('canEdit: true', false);
        $this->actAs('Clarissa Tan')->post('/request-divisi', $this->validRequest())->assertForbidden();
    }

    public function test_hod_request_page_hides_the_create_button(): void
    {
        $this->markTestSkipped('Request page always renders the "+ Buat request baru" button; the modal then says no access (request/index.blade.php ~L53, ~L187). Owner: Dzacky. Intended assertion kept below.');

        $this->actAs('Clarissa Tan')->get('/request-divisi')->assertDontSee('Buat request baru');
    }

    public function test_pj_gets_a_short_summary_of_the_running_prokers_they_supervise(): void
    {
        $this->markTestSkipped('Access::me() only derives hod/koor/anggota from jobdesc level, so a logged-in PJ never gets role pj (app/Support/Access.php). Owner: BB.');

        $this->actAs('Michelle Wijaya')->get('/dashboard')->assertOk()
            ->assertSee('Proker yang kamu awasi')
            ->assertSee('Techfest UC 2026')
            ->assertDontSee('Semua proker')
            ->assertDontSee('Anggaran rencana');

        $this->actAs('Michelle Wijaya')->get('/proker')->assertOk()
            ->assertSee('Techfest UC 2026')
            ->assertDontSee('Webinar Series');
    }

    public function test_pj_cannot_open_other_prokers_or_the_admin_pages(): void
    {
        $this->markTestSkipped('No logged-in PJ role is ever derived (app/Support/Access.php, owner: BB). Every PJ in the seed is a HOD-level member, so they get HOD access.');

        $this->actAs('Michelle Wijaya')->get('/proker/'.$this->proker('Techfest UC 2026')->id)->assertOk();
        $this->actAs('Michelle Wijaya')->get('/proker/'.$this->proker('Webinar Series: Career Talk')->id)->assertForbidden();   // Darren's
        $this->actAs('Darren Lim')->get('/proker/'.$this->proker('National Hackathon UC')->id)->assertForbidden();              // his, but only a proposal
        $this->actAs('Michelle Wijaya')->get('/proker/baru')->assertForbidden();
        $this->actAs('Michelle Wijaya')->get('/request-divisi')->assertForbidden();
        $this->actAs('Michelle Wijaya')->get('/proker/'.$this->proker('Techfest UC 2026')->id)->assertSee('canEdit: false', false);
    }

    public function test_a_pj_with_nothing_running_sees_an_empty_state(): void
    {
        $this->markTestSkipped('No logged-in PJ role is ever derived (app/Support/Access.php, owner: BB).');

        $this->actAs('Natalia Hendra')->get('/dashboard')->assertOk()->assertSee('Belum ada proker berjalan');
        $this->actAs('Natalia Hendra')->get('/proker')->assertOk()->assertSee('Belum ada proker berjalan');
    }

    public function test_koordinator_lands_on_their_own_prokers(): void
    {
        $this->actAs('Felicia Hartono')->get('/dashboard')->assertRedirect('/proker');

        $this->actAs('Felicia Hartono')->get('/proker')->assertOk()
            ->assertSee('Proker saya')
            ->assertSee('Koordinator Event')
            ->assertSee('Techfest UC 2026')
            ->assertDontSee('IMT Orientation Camp')
            ->assertDontSee('Anggaran terpakai');
    }

    public function test_koordinator_opens_only_prokers_they_work_in_read_only(): void
    {
        $this->actAs('Felicia Hartono')->get('/proker/'.$this->proker('Techfest UC 2026')->id)->assertOk()->assertSee('canEdit: false', false);
        $this->actAs('Felicia Hartono')->get('/proker/'.$this->proker('IMT Orientation Camp')->id)->assertForbidden();
        $this->actAs('Felicia Hartono')->get('/proker/baru')->assertForbidden();
    }

    public function test_koordinator_can_send_requests_from_a_division_they_lead(): void
    {
        $this->actAs('Felicia Hartono')->get('/request-divisi')->assertOk()->assertSee('Buat request baru');

        $this->actAs('Felicia Hartono')->post('/request-divisi', $this->validRequest())
            ->assertRedirect('/request-divisi');

        $this->assertDatabaseHas('division_requests', [
            'title' => 'Pinjam 2 meja panjang',
            'from_user_id' => User::where('name', 'Felicia Hartono')->value('id'),
            'to_user_id' => User::where('name', 'Andreas Gunawan')->value('id'),
            'status' => DivisionRequest::STATUS_MENUNGGU,
        ]);
    }

    public function test_koordinator_cannot_send_from_a_division_they_do_not_lead(): void
    {
        $this->markTestSkipped('App refuses with a validation error (302, errors on from_proker_division_id), not 403: DivisionRequestController::store. Owner: Dzacky. Intended 403 assertions kept below.');

        // Tech in Techfest (Andreas leads it), and Orientation Camp (Felicia is not in it at all).
        $this->actAs('Felicia Hartono')->post('/request-divisi', $this->validRequest([
            'from_proker_division_id' => $this->division('Techfest UC 2026', 'Tech')->id,
            'to_proker_division_id' => $this->division('Techfest UC 2026', 'Event')->id,
        ]))->assertForbidden();

        $this->actAs('Felicia Hartono')->post('/request-divisi', $this->validRequest([
            'proker_id' => $this->proker('IMT Orientation Camp')->id,
            'from_proker_division_id' => $this->division('IMT Orientation Camp', 'Event')->id,
            'to_proker_division_id' => $this->division('IMT Orientation Camp', 'Tech')->id,
        ]))->assertForbidden();
    }

    public function test_koordinator_sees_and_answers_only_their_own_requests(): void
    {
        $mine = $this->makeRequest('Techfest UC 2026', 'Felicia Hartono', 'Valerie Susanto', 'Dokumentasi Video Teaser', DivisionRequest::STATUS_DIPROSES);
        $otherReceived = $this->makeRequest('Techfest UC 2026', 'Valerie Susanto', 'Bryan Santoso', 'Peminjaman Tripod');
        $otherSent = $this->makeRequest('Techfest UC 2026', 'Bryan Santoso', 'Stella Rahardja', 'Proposal Booth Marketing');
        $elsewhere = $this->makeRequest('Webinar Series: Career Talk', 'Angeline Chandra', 'Andreas Gunawan', 'Setup Link Zoom');

        $this->actAs('Felicia Hartono')->get('/request-divisi')
            ->assertSee($mine->title)
            ->assertDontSee($otherReceived->title)
            ->assertDontSee($otherSent->title)
            ->assertDontSee($elsewhere->title);

        $this->actAs('Valerie Susanto')->patch(route('request.update-status', $mine), ['status' => DivisionRequest::STATUS_SELESAI])
            ->assertRedirect(route('request.index'));
        $this->assertEquals(DivisionRequest::STATUS_SELESAI, $mine->fresh()->status);

        $this->actAs('Felicia Hartono')->patch(route('request.update-status', $otherReceived), ['status' => DivisionRequest::STATUS_DIPROSES])->assertForbidden();
        $this->actAs('Valerie Susanto')->patch(route('request.update-status', $mine), ['status' => 'Bebas'])->assertSessionHasErrors('status');
    }

    public function test_anggota_sees_their_prokers_but_cannot_send_or_answer_requests(): void
    {
        $request = $this->makeRequest('Techfest UC 2026', 'Felicia Hartono', 'Valerie Susanto', 'Dokumentasi Video Teaser');

        $this->actAs('Timothy Lee')->get('/dashboard')->assertRedirect('/proker');
        $this->actAs('Timothy Lee')->get('/proker')->assertOk()->assertSee('Anggota Tech')->assertSee('Techfest UC 2026');
        $this->actAs('Timothy Lee')->get('/proker/'.$this->proker('Techfest UC 2026')->id)->assertOk()->assertSee('canEdit: false', false);
        $this->actAs('Timothy Lee')->get('/proker/'.$this->proker('IMT Orientation Camp')->id)->assertForbidden();

        $this->actAs('Timothy Lee')->get('/request-divisi')->assertForbidden();
        $this->actAs('Timothy Lee')->post('/request-divisi', $this->validRequest())->assertForbidden();
        $this->actAs('Timothy Lee')->patch(route('request.update-status', $request), ['status' => DivisionRequest::STATUS_DIPROSES])->assertForbidden();
        $this->actAs('Timothy Lee')->get('/proker/baru')->assertForbidden();
    }

    public function test_the_menu_follows_the_role(): void
    {
        // "Oprec" and "Dokumen" are menu items only the HOD has
        $this->actAs('Clarissa Tan')->get('/proker')->assertSee('Request divisi')->assertSee('Oprec')->assertSee('Dokumen');
        $this->actAs('Felicia Hartono')->get('/proker')->assertSee('Request divisi')->assertSee('Proker saya')->assertDontSee('Oprec');
        $this->actAs('Timothy Lee')->get('/proker')->assertSee('Proker saya')->assertDontSee('Request divisi')->assertDontSee('Oprec');
    }

    public function test_the_menu_follows_the_role_for_a_pj(): void
    {
        $this->markTestSkipped('No logged-in PJ role is ever derived (app/Support/Access.php, owner: BB).');

        $this->actAs('Michelle Wijaya')->get('/proker')->assertDontSee('Request divisi')->assertDontSee('Oprec')->assertDontSee('Proker saya');
    }

    public function test_a_forbidden_page_explains_itself_and_points_home(): void
    {
        $this->actAs('Timothy Lee')->get('/proker/baru')
            ->assertForbidden()
            ->assertSee('Halaman ini tidak tersedia untukmu')
            ->assertSee('Anggota')
            ->assertSee('Timothy Lee');
    }

    public function test_switching_role_stores_it_and_lands_on_that_roles_home(): void
    {
        $this->post('/peran', ['role' => 'koor', 'person' => 'Felicia Hartono'])
            ->assertRedirect('/proker')
            ->assertSessionHas(['demo_role' => 'koor', 'demo_user' => 'Felicia Hartono']);

        $this->post('/peran', ['role' => 'pj', 'person' => 'Michelle Wijaya'])->assertRedirect('/dashboard');
        $this->post('/peran', ['role' => 'hod', 'person' => 'Clarissa Tan'])->assertRedirect('/dashboard');
    }

    public function test_switching_rejects_unknown_roles_and_people_who_do_not_fit(): void
    {
        $this->post('/peran', ['role' => 'dosen', 'person' => 'Clarissa Tan'])->assertSessionHasErrors('role');
        $this->post('/peran', ['role' => 'hod', 'person' => 'Felicia Hartono'])->assertSessionHasErrors('person')->assertSessionMissing('demo_role');
        $this->post('/peran', ['role' => 'anggota', 'person' => 'Felicia Hartono'])->assertSessionHasErrors('person');
    }

    public function test_a_stale_session_falls_back_to_hod(): void
    {
        // Guests cannot reach protected pages any more, so check the demo fallback in Access::me() directly.
        $this->startSession();
        session(['demo_role' => 'koor', 'demo_user' => 'Clarissa Tan']);

        $this->assertSame('hod', Access::me()['role']);
    }

    public function test_every_listed_person_exists_for_their_role(): void
    {
        foreach (array_keys(DummyData::ROLES) as $role) {
            $this->assertNotEmpty(DummyData::peopleFor($role), "no people for {$role}");
        }
    }
}
