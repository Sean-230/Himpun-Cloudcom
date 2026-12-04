<?php

namespace Tests\Feature;

use App\Enums\ProkerStatus;
use App\Models\DivisionRequest;
use App\Models\Membership;
use App\Models\OprecVacancy;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\ProkerDivisionJobdesc;
use App\Models\ProkerMeeting;
use App\Models\Task;
use App\Models\User;
use App\Support\Access;
use App\Support\ProkerAccess;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProkerHodTest extends TestCase
{
    use RefreshDatabase;

    // Techfest: Clarissa Tan is SU HOD, Rafael PJ, Felicia leads Event, Andreas leads Tech, Timothy is a Tech member.
    private Proker $proker;

    private Proker $other;

    private User $hod;

    private Membership $membership;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        $this->proker = Proker::where('name', 'Techfest UC 2026')->firstOrFail();
        $this->other = Proker::where('id', '!=', $this->proker->id)->where('term_id', $this->proker->term_id)
            ->whereHas('divisions')->firstOrFail();

        // A plain staff member of the term who sits in no committee yet.
        $this->hod = User::factory()->create(['name' => 'Hana Proker']);
        $template = Membership::where('user_id', $this->user('Timothy Lee')->id)->where('term_id', $this->proker->term_id)->firstOrFail();
        $this->membership = Membership::create(['user_id' => $this->hod->id] + $template->only(['organisation_id', 'term_id', 'division_id', 'jobdesc_id', 'status']));

        Task::query()->delete();
        ProkerMeeting::query()->delete();
        $this->withoutVite();
    }

    private function user(string $name): User
    {
        return User::where('name', $name)->firstOrFail();
    }

    private function appoint(): void
    {
        ProkerAssignment::create(['proker_id' => $this->proker->id, 'membership_id' => $this->membership->id, 'role' => ProkerAssignment::ROLE_HOD]);
    }

    private function division(Proker $proker, ?string $name = null): ProkerDivision
    {
        return $proker->divisions()->when($name, fn ($q) => $q->where('name', $name))->firstOrFail();
    }

    private function meeting(Proker $proker, string $scope, string $place, ?ProkerDivision $division = null): ProkerMeeting
    {
        return ProkerMeeting::create(['proker_id' => $proker->id, 'scope' => $scope, 'proker_division_id' => $division?->id, 'weekday' => 1, 'starts_at' => '19:00', 'place' => $place]);
    }

    public function test_only_su_hod_appoints_and_global_role_does_not_change(): void
    {
        $url = "/proker/{$this->proker->id}/hod";
        $rafael = $this->user('Rafael Santoso');
        $this->actingAs($rafael)->put($url, ['membership_id' => $this->membership->id])->assertForbidden();

        $su = $this->user('Clarissa Tan');
        $taken = $this->proker->assignments()->where('role', ProkerAssignment::ROLE_KETUPEL)->value('membership_id');
        $this->actingAs($su)->put($url, ['membership_id' => $taken])->assertSessionHasErrors('membership_id');
        $this->put($url, ['membership_id' => $this->membership->id])->assertSessionHasNoErrors();
        $this->assertSame('HOD Proker', ProkerAccess::roleLabel($this->proker, $this->hod));
        $this->get("/proker/{$this->proker->id}")->assertOk()->assertSee('HOD Proker: Hana Proker');

        $this->actingAs($this->hod);
        $this->assertSame('anggota', Access::me()['role']);

        $this->actingAs($su)->put($url, ['membership_id' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('proker_assignments', ['proker_id' => $this->proker->id, 'role' => ProkerAssignment::ROLE_HOD]);
    }

    public function test_su_hod_renames_a_proker_and_changes_the_ketupel(): void
    {
        $url = "/proker/{$this->proker->id}";
        $data = ['name' => 'Techfest Baru', 'starts_on' => '2027-03-01', 'location' => 'Aula'];
        $this->actingAs($this->user('Rafael Santoso'))->patch($url, $data)->assertForbidden();
        $this->put($url.'/ketupel', ['membership_id' => $this->membership->id])->assertForbidden();

        $this->actingAs($this->user('Clarissa Tan'))->patch($url, ['name' => ''] + $data)->assertSessionHasErrors('name');
        $this->patch($url, $data)->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee('Techfest Baru')->assertSee('Ubah nama, tanggal, dan lokasi');

        $ketupel = $this->proker->assignments()->where('role', ProkerAssignment::ROLE_KETUPEL)->sole();
        $taken = $this->proker->assignments()->where('role', ProkerAssignment::ROLE_MEMBER)->value('membership_id');
        $this->put($url.'/ketupel', ['membership_id' => $taken])->assertSessionHasErrors('membership_id');
        $this->put($url.'/ketupel', ['membership_id' => $this->membership->id])->assertSessionHasNoErrors();
        $this->assertModelMissing($ketupel);
        $koor = $this->proker->assignments()->where('role', ProkerAssignment::ROLE_KOORDINATOR)->firstOrFail();
        $pj = $this->proker->assignments()->where('role', ProkerAssignment::ROLE_KETUPEL)->sole();
        $this->assertContains($koor->reports_to_id, [$pj->id, $this->proker->assignments()->where('role', ProkerAssignment::ROLE_HOD)->value('id')]);
        $this->put($url.'/ketupel', ['membership_id' => ''])->assertSessionHasNoErrors();
        $this->assertModelMissing($pj);
        $this->put($url.'/ketupel', ['membership_id' => $this->membership->id])->assertSessionHasNoErrors();
        $this->assertSame('PJ', ProkerAccess::roleLabel($this->proker, $this->hod));
    }

    public function test_saving_a_committee_keeps_the_people_who_stay(): void
    {
        $event = $this->division($this->proker, 'Event');
        $rows = $this->proker->assignments()->where('proker_division_id', $event->id)->get();
        $koor = $rows->firstWhere('role', ProkerAssignment::ROLE_KOORDINATOR);
        $ketupel = $this->proker->assignments()->where('role', ProkerAssignment::ROLE_KETUPEL)->sole();
        $koor->update(['reports_to_id' => $ketupel->id]);
        $leaver = ProkerAssignment::create(['proker_id' => $this->proker->id, 'membership_id' => $this->membership->id, 'proker_division_id' => $event->id, 'role' => 'member', 'reports_to_id' => $koor->id]);
        $keep = $rows->map(fn ($a) => ['membership_id' => $a->membership_id, 'role' => $a->role])->all();
        $save = fn (array $list) => $this->actingAs($this->user('Clarissa Tan'))->postJson("/proker/{$this->proker->id}/assignments", ['division_id' => $event->id, 'assignments' => $list])->assertOk();

        $save($keep);
        $this->assertModelMissing($leaver);
        $this->assertSame($ketupel->id, $koor->fresh()->reports_to_id);

        $save([['membership_id' => $this->membership->id, 'role' => 'member'], ...$keep]);
        $this->assertSame($koor->id, ProkerAssignment::where('proker_id', $this->proker->id)->where('membership_id', $this->membership->id)->sole()->reports_to_id);

        $save([]);
        $this->assertSame(0, $this->proker->assignments()->where('proker_division_id', $event->id)->count());
    }

    public function test_meetings_timeline_and_budget_are_limited_to_their_proker(): void
    {
        $this->appoint();
        $data = ['scope' => 'pleno', 'weekday' => 2, 'starts_at' => '18:00'];
        $item = ['title' => 'Gladi', 'starts_on' => '2026-12-10'];
        $foreign = $this->meeting($this->other, 'pleno', 'Aula');

        $this->actingAs($this->hod);
        $id = $this->postJson("/proker/{$this->proker->id}/meeting", $data)->assertCreated()->json('id');
        $this->deleteJson("/proker/{$this->proker->id}/meeting/{$id}")->assertOk();
        $this->postJson("/proker/{$this->other->id}/meeting", $data)->assertForbidden();
        $this->deleteJson("/proker/{$this->other->id}/meeting/{$foreign->id}")->assertForbidden();

        $this->post("/timeline/{$this->proker->id}", $item)->assertSessionHasNoErrors()->assertRedirect('/timeline');
        $added = $this->proker->timelineItems()->where('title', 'Gladi')->firstOrFail();
        $this->patch("/timeline/{$this->proker->id}/{$added->id}", ['title' => 'Gladi bersih'] + $item)->assertRedirect('/timeline');
        $this->delete("/timeline/{$this->proker->id}/{$added->id}")->assertRedirect('/timeline');
        $this->post("/timeline/{$this->other->id}", $item)->assertForbidden();

        // Jobdesc, committee and status stay with the SU HOD.
        $this->patch("/proker/{$this->proker->id}/status", ['status' => 'berjalan'])->assertForbidden();
        $this->postJson("/proker/{$this->proker->id}/assignments", [])->assertForbidden();
        $this->postJson("/proker/{$this->proker->id}/division/{$this->division($this->proker)->id}/jobdesc", [])->assertForbidden();

        $this->get("/anggaran/{$this->proker->id}")->assertOk();
        $this->get("/anggaran/{$this->other->id}")->assertForbidden();
        $this->post("/anggaran/{$this->proker->id}", [])->assertForbidden();

        $this->actingAs($this->user('Timothy Lee'))->postJson("/proker/{$this->proker->id}/meeting", $data)->assertForbidden();
    }

    public function test_todos_in_any_division_of_their_proker_and_on_the_timeline(): void
    {
        $this->appoint();
        $event = $this->division($this->proker, 'Event');
        $tech = $this->division($this->proker, 'Tech');
        $theirs = Task::create(['proker_id' => $this->other->id, 'proker_division_id' => $this->division($this->other)->id, 'title' => 'Urusan proker lain', 'due_on' => '2026-12-12']);
        Task::create(['proker_id' => $event->proker_id, 'proker_division_id' => $event->id, 'title' => 'Urusan Event', 'due_on' => '2026-12-11']);

        $this->actingAs($this->hod)->post('/todo', ['proker_division_id' => $tech->id, 'title' => 'Foto panggung', 'due_on' => '2026-12-10'])->assertSessionHasNoErrors();
        $task = Task::where('title', 'Foto panggung')->firstOrFail();
        $this->assertTrue($task->from_hod);
        $this->patch("/todo/{$task->id}", ['title' => 'Foto venue', 'due_on' => '2026-12-10'])->assertRedirect('/todo');
        $this->patch("/todo/{$task->id}/status", ['status' => 'doing'])->assertRedirect('/todo');
        $this->get('/timeline')->assertOk()->assertSee('Foto venue')->assertSee('Urusan Event')->assertDontSee('Urusan proker lain')->assertSee('Tambah agenda');
        $this->delete("/todo/{$task->id}")->assertRedirect('/todo');

        $this->post('/todo', ['proker_division_id' => $theirs->proker_division_id, 'title' => 'X', 'due_on' => '2026-12-10'])->assertForbidden();
        $this->patch("/todo/{$theirs->id}", ['title' => 'X', 'due_on' => '2026-12-10'])->assertForbidden();
        $this->delete("/todo/{$theirs->id}")->assertForbidden();

        $this->actingAs($this->user('Timothy Lee'))->get('/timeline')->assertOk()->assertDontSee('Urusan Event')->assertDontSee('Tambah agenda');
    }

    public function test_oprec_is_theirs_for_their_proker_only(): void
    {
        $this->appoint();
        $data = ['title' => 'Staff dokumentasi', 'quota' => 2, 'status' => 'closed'];
        $foreign = OprecVacancy::create($data + ['proker_id' => $this->other->id, 'proker_division_id' => $this->division($this->other)->id]);

        $this->actingAs($this->hod)->post('/oprec', $data + ['proker_division_id' => $this->division($this->proker)->id])->assertSessionHasNoErrors();
        $vacancy = OprecVacancy::where('proker_id', $this->proker->id)->where('title', 'Staff dokumentasi')->firstOrFail();
        $this->get('/oprec')->assertOk()->assertSee(route('oprec.show', $vacancy))->assertDontSee(route('oprec.show', $foreign));
        $this->get("/oprec/{$vacancy->id}")->assertOk();
        $this->patch("/oprec/{$vacancy->id}", ['title' => 'Dokum'] + $data)->assertSessionHasNoErrors();

        $newcomer = User::factory()->create();
        $membership = Membership::create(['user_id' => $newcomer->id] + $this->membership->only(['organisation_id', 'term_id', 'division_id', 'jobdesc_id', 'status']));
        $this->post("/oprec/{$vacancy->id}/anggota", ['membership_id' => $membership->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('proker_assignments', ['proker_id' => $this->proker->id, 'membership_id' => $membership->id, 'role' => 'member']);
        $applicant = $vacancy->applicants()->firstOrFail();
        $this->patch("/oprec/{$vacancy->id}/pelamar/{$applicant->id}", ['status' => 'accepted'])->assertSessionHasErrors('status');

        $this->post('/oprec', $data + ['proker_division_id' => $foreign->proker_division_id])->assertForbidden();
        $this->get("/oprec/{$foreign->id}")->assertForbidden();
        $this->patch("/oprec/{$foreign->id}", $data)->assertForbidden();
        $this->post("/oprec/{$foreign->id}/anggota", ['membership_id' => $membership->id])->assertForbidden();

        $this->actingAs($this->user('Timothy Lee'))->get("/oprec/{$vacancy->id}")->assertForbidden();
        $this->post('/oprec', [])->assertForbidden();
    }

    public function test_dashboard_shows_relevant_meetings_and_all_tickets(): void
    {
        $this->appoint();
        $event = $this->division($this->proker, 'Event');
        $tech = $this->division($this->proker, 'Tech');
        $this->meeting($this->proker, 'pleno', 'Ruang Pleno');
        $this->meeting($this->proker, 'koor', 'Ruang Koor');
        $this->meeting($this->proker, 'division', 'Ruang Tech', $tech);
        DivisionRequest::create([
            'proker_id' => $this->proker->id, 'from_proker_division_id' => $event->id, 'to_proker_division_id' => $tech->id,
            'from_user_id' => $this->user('Felicia Hartono')->id, 'to_user_id' => $this->user('Andreas Gunawan')->id,
            'title' => 'Pinjam meja', 'due_on' => '2999-01-01',
        ]);

        $this->actingAs($this->hod)->get('/dashboard')->assertOk()
            ->assertSee('Ruang Pleno')->assertSee('Ruang Koor')->assertDontSee('Ruang Tech')->assertSee('Pinjam meja')->assertSee('HOD Proker');
        $this->actingAs($this->user('Timothy Lee'))->get('/dashboard')->assertSee('Ruang Pleno')->assertSee('Ruang Tech')->assertDontSee('Ruang Koor');
        $this->actingAs($this->user('Felicia Hartono'))->get('/dashboard')->assertSee('Ruang Koor')->assertDontSee('Ruang Tech');
    }

    public function test_proker_creation_accepts_an_optional_hod_proker(): void
    {
        $data = ['name' => 'Proker Baru', 'type' => 'new', 'hari_h' => today()->addMonth()->toDateString(), 'divisions' => [['name' => 'Event']]];
        $this->actingAs($this->user('Clarissa Tan'));

        $this->post('/proker', $data + ['hod_membership_id' => $this->membership->id, 'ketupel_membership_id' => $this->membership->id])
            ->assertSessionHasErrors('ketupel_membership_id');
        $this->post('/proker', ['divisions' => [['name' => 'Event', 'anggota' => [$this->membership->id]]], 'hod_membership_id' => $this->membership->id] + $data)
            ->assertSessionHasErrors('hod_membership_id');
        $this->post('/proker', $data + ['hod_membership_id' => $this->membership->id])->assertSessionHasNoErrors();

        $proker = Proker::where('name', 'Proker Baru')->firstOrFail();
        $this->assertSame([ProkerAssignment::ROLE_HOD], $proker->assignments()->pluck('role')->all());
    }

    public function test_a_finished_proker_is_a_short_read_only_page_for_everyone_but_hod(): void
    {
        $this->appoint();
        $this->proker->update(['status' => ProkerStatus::Selesai]);
        $url = "/proker/{$this->proker->id}";
        $event = $this->division($this->proker, 'Event');
        $inventory = $this->division($this->proker, 'Inventory');
        $mine = $event->jobdescs()->firstOrFail();
        $theirs = ProkerDivisionJobdesc::create(['proker_division_id' => $inventory->id, 'title' => 'Jobdesc Gudang Rahasia', 'days_before' => 3, 'done' => false]);
        $event->jobdescs()->where('id', '!=', $mine->id)->delete();
        $felicia = $this->user('Felicia Hartono');

        $page = $this->actingAs($felicia)->get($url)->assertOk()
            ->assertSee('Techfest UC 2026')->assertSee('Auditorium UC')->assertSee('Selesai')->assertSee('Koordinator Event')
            ->assertSee('Divisi Event')->assertSee($mine->title)
            ->assertDontSee('prokerDetail')->assertDontSee('Inventory')->assertDontSee($theirs->title)->assertDontSee('Saran AI')
            ->assertDontSee('Anggaran');
        foreach (['Rafael Santoso', 'Bryan Santoso', 'Angeline Chandra', 'Hana Proker'] as $name) {
            $page->assertDontSee($name);
        }
        $page->assertDontSee($felicia->email)->assertDontSee($this->user('Rafael Santoso')->email);

        // No division: header facts and a note only.
        foreach (['Rafael Santoso', 'Hana Proker'] as $name) {
            $this->actingAs($this->user($name))->get($url)->assertOk()
                ->assertSee('Kamu tidak memegang divisi di proker ini.')->assertDontSee('Inventory')->assertDontSee('Jobdesc Gudang Rahasia');
        }

        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($this->user('Clarissa Tan'))->get($url)->assertOk()->assertSee('Inventory')->assertSee('Jobdesc Gudang Rahasia');
    }

    public function test_a_finished_proker_is_closed_to_hod_proker_pj_and_koordinator_writes(): void
    {
        $this->appoint();
        $event = $this->division($this->proker, 'Event');
        $task = Task::create(['proker_id' => $this->proker->id, 'proker_division_id' => $event->id, 'title' => 'To-do Arsip Rahasia', 'due_on' => '2026-12-20', 'status' => 'todo']);
        $felicia = $this->user('Felicia Hartono');
        $agenda = ['title' => 'Agenda', 'starts_on' => '2026-12-20'];

        // Still running: the same people may write.
        $this->actingAs($this->hod)->post("/timeline/{$this->proker->id}", $agenda)->assertRedirect();
        $this->actingAs($felicia)->get('/todo')->assertSee('To-do Arsip Rahasia');

        $this->proker->update(['status' => ProkerStatus::Selesai]);

        $this->actingAs($this->hod)->post("/timeline/{$this->proker->id}", $agenda)->assertForbidden();
        $this->postJson("/proker/{$this->proker->id}/meeting", ['scope' => 'pleno', 'weekday' => 1, 'starts_at' => '19:00'])->assertForbidden();
        $this->patch("/todo/{$task->id}/status", ['status' => 'done'])->assertForbidden();
        $this->actingAs($felicia)->patch("/todo/{$task->id}/status", ['status' => 'done'])->assertForbidden();
        $this->get('/todo')->assertDontSee('To-do Arsip Rahasia');
        $this->get('/dashboard')->assertDontSee('To-do Arsip Rahasia');
        $this->get('/timeline')->assertOk()->assertDontSee('To-do Arsip Rahasia');
        $this->actingAs($this->user('Rafael Santoso'))->postJson("/proker/{$this->proker->id}/assignments", ['division_id' => $event->id, 'assignments' => []])->assertForbidden();

        // HOD keeps full access.
        $this->actingAs($this->user('Clarissa Tan'))->patch("/todo/{$task->id}/status", ['status' => 'done'])->assertRedirect();
    }
}
