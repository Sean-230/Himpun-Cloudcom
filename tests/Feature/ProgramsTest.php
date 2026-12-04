<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\Intern;
use App\Models\Membership;
use App\Models\OprecApplicant;
use App\Models\OprecVacancy;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramsTest extends TestCase
{
    use RefreshDatabase;

    // Techfest: Michelle is HOD, Felicia coordinates Event; Clarissa Tan is not on the committee.
    private Proker $proker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        $this->proker = Proker::where('name', 'Techfest UC 2026')->firstOrFail();
        $this->withoutVite();
    }

    private function user(string $name): User
    {
        return User::where('name', $name)->firstOrFail();
    }

    private function as(string $name): static
    {
        return $this->actingAs($this->user($name));
    }

    private function outsider(int $skip = 0): User
    {
        $busy = ProkerAssignment::where('proker_id', $this->proker->id)->pluck('membership_id');

        return Membership::whereNotIn('id', $busy)->whereNotNull('division_id')->orderBy('id')->skip($skip)->firstOrFail()->user;
    }

    private function vacancy(array $override = []): OprecVacancy
    {
        $division = $this->proker->divisions()->where('name', 'Event')->firstOrFail();

        return OprecVacancy::create($override + ['proker_id' => $this->proker->id, 'proker_division_id' => $division->id, 'title' => 'Staff acara', 'quota' => 1, 'status' => 'open']);
    }

    public function test_everyone_previews_only_their_own_account(): void
    {
        $this->get('/akun')->assertRedirect(route('login'));

        $this->as('Felicia Hartono')->get('/akun')->assertOk()
            ->assertSee($this->user('Felicia Hartono')->email)
            ->assertSee('Koordinator Event')
            ->assertDontSee($this->user('Michelle Wijaya')->email);

        $dosen = User::factory()->create();
        $this->proker->organisation->update(['advisor_user_id' => $dosen->id]);
        $this->actingAs($dosen)->get('/akun')->assertOk()->assertSee('Dosen Pembina');
    }

    public function test_hod_opens_a_vacancy_and_accepting_adds_the_member(): void
    {
        $division = $this->proker->divisions()->where('name', 'Event')->firstOrFail();
        $this->as('Michelle Wijaya')->post('/oprec', ['proker_division_id' => $division->id, 'title' => 'Staff acara', 'quota' => 1, 'status' => 'open'])->assertSessionHasNoErrors();
        $vacancy = OprecVacancy::firstOrFail();
        [$first, $second] = [$this->outsider(), $this->outsider(1)];

        foreach ([$first, $second] as $applicant) {
            $this->actingAs($applicant)->get('/oprec')->assertOk()->assertSee('Staff acara');
            $this->post("/oprec/{$vacancy->id}/lamar", ['notes' => 'Mau ikut'])->assertSessionHasNoErrors();
            $this->post("/oprec/{$vacancy->id}/lamar")->assertSessionHasNoErrors(); // twice is still one application
        }
        $this->assertDatabaseCount('oprec_applicants', 2);

        $this->as('Michelle Wijaya')->get("/oprec/{$vacancy->id}")->assertOk()->assertSee($first->name);
        [$a, $b] = OprecApplicant::orderBy('id')->get()->all();
        $this->patch("/oprec/{$vacancy->id}/pelamar/{$a->id}", ['status' => 'accepted'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('proker_assignments', ['id' => $a->refresh()->proker_assignment_id, 'proker_division_id' => $division->id, 'role' => 'member']);

        $this->patch("/oprec/{$vacancy->id}/pelamar/{$b->id}", ['status' => 'accepted'])->assertSessionHasErrors('status'); // quota full
        $this->patch("/oprec/{$vacancy->id}/pelamar/{$a->id}", ['status' => 'rejected'])->assertSessionHasErrors('status'); // still on the committee
    }

    public function test_hod_adds_a_member_directly_once(): void
    {
        $vacancy = $this->vacancy(['quota' => 5]);
        $membershipId = $this->outsider()->memberships()->value('id');
        $this->as('Michelle Wijaya');

        $this->post("/oprec/{$vacancy->id}/anggota", ['membership_id' => $membershipId])->assertSessionHasNoErrors();
        $this->post("/oprec/{$vacancy->id}/anggota", ['membership_id' => $membershipId])->assertSessionHasErrors('status');
        $this->assertSame(1, ProkerAssignment::where('proker_id', $this->proker->id)->where('membership_id', $membershipId)->count());
    }

    public function test_only_hod_manages_oprec_and_closed_vacancies_refuse_applications(): void
    {
        $vacancy = $this->vacancy(['status' => 'closed']);
        $this->actingAs($this->outsider());

        $this->get("/oprec/{$vacancy->id}")->assertForbidden();
        $this->post('/oprec', [])->assertForbidden();
        $this->post("/oprec/{$vacancy->id}/anggota", ['membership_id' => 1])->assertForbidden();
        $this->get('/oprec')->assertOk()->assertDontSee('Staff acara');
        $this->post("/oprec/{$vacancy->id}/lamar")->assertSessionHasErrors('apply');
    }

    public function test_hod_renames_the_programme_and_it_shows_in_the_menu(): void
    {
        $this->as('Michelle Wijaya')->get('/internship')->assertOk()->assertSee('Internship');
        $this->patch('/internship/nama', ['internship_name' => 'Pulse'])->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertSee('Pulse');
        $this->patch('/internship/nama', ['internship_name' => ''])->assertSessionHasNoErrors();
        $this->assertSame('Internship', $this->proker->organisation->refresh()->internshipName());
    }

    public function test_a_new_intern_is_registered_mentored_and_inducted_on_passing(): void
    {
        $term = Term::where('is_active', true)->firstOrFail();
        $division = Division::where('term_id', $term->id)->where('name', 'Tech')->firstOrFail();
        $mentor = $this->user('Andreas Gunawan')->memberships()->firstOrFail();

        $this->as('Michelle Wijaya')->post('/internship', [
            'name' => 'Junior Baru', 'nim' => 'INT1', 'email' => 'junior@example.com',
            'division_id' => $division->id, 'cohort' => '5', 'mentor_membership_id' => $mentor->id,
        ])->assertSessionHasNoErrors();

        $intern = Intern::firstOrFail();
        $this->assertSame('Intern', $intern->membership->jobdesc->title);
        $this->assertNull($intern->membership->user->password);
        $this->as('Andreas Gunawan')->get('/akun')->assertSee('Mentor untuk Junior Baru');

        $this->as('Michelle Wijaya')->patch("/internship/{$intern->id}", ['status' => 'passed', 'score' => 88, 'mentor_membership_id' => $mentor->id])->assertSessionHasNoErrors();
        $this->assertSame('Anggota', $intern->membership->refresh()->jobdesc->title);
        $this->assertSame(88, $intern->refresh()->score);

        $this->post('/internship', ['membership_id' => $intern->membership_id, 'cohort' => '5'])->assertSessionHasErrors('membership_id');
        $this->patch("/internship/{$intern->id}", ['status' => 'active', 'mentor_membership_id' => $intern->membership_id])->assertSessionHasErrors('mentor_membership_id');
        $this->as('Andreas Gunawan')->get('/internship')->assertForbidden();
    }
}
