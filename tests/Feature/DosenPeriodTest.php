<?php

namespace Tests\Feature;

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

class DosenPeriodTest extends TestCase
{
    use RefreshDatabase;

    private User $advisor;

    private Organisation $org;

    private Term $term;

    private Division $division;

    private Jobdesc $staff;

    private Organisation $otherOrg;

    private Term $otherTerm;

    private Division $otherDivision;

    private Jobdesc $otherJobdesc;

    protected function setUp(): void
    {
        parent::setUp();

        $this->advisor = User::factory()->create(['name' => 'Dr. Dosen']);
        $this->org = $this->makeOrg('su-imt', $this->advisor);
        $this->term = $this->makeTerm($this->org, '25/26', true);
        $this->division = Division::create(['organisation_id' => $this->org->id, 'term_id' => $this->term->id, 'name' => 'Tech']);
        $this->staff = $this->makeJobdesc($this->org, $this->term, $this->division, 'Staff Tech', 'staff');

        $otherAdvisor = User::factory()->create();
        $this->otherOrg = $this->makeOrg('other-org', $otherAdvisor);
        $this->otherTerm = $this->makeTerm($this->otherOrg, '25/26', true);
        $this->otherDivision = Division::create(['organisation_id' => $this->otherOrg->id, 'term_id' => $this->otherTerm->id, 'name' => 'Tech']);
        $this->otherJobdesc = $this->makeJobdesc($this->otherOrg, $this->otherTerm, $this->otherDivision, 'Staff Other', 'staff');
    }

    private function makeOrg(string $slug, User $advisor): Organisation
    {
        return Organisation::create(['name' => $slug, 'slug' => $slug, 'type' => 'himpunan', 'advisor_user_id' => $advisor->id]);
    }

    private function makeTerm(Organisation $org, string $name, bool $active = false): Term
    {
        return Term::create([
            'organisation_id' => $org->id,
            'name' => $name,
            'starts_on' => '2025-08-01',
            'ends_on' => '2026-07-31',
            'is_active' => $active,
        ]);
    }

    private function makeJobdesc(Organisation $org, Term $term, ?Division $division, string $title, string $level): Jobdesc
    {
        return Jobdesc::create([
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'division_id' => $division?->id,
            'title' => $title,
            'level' => $level,
        ]);
    }

    private function member(User $user, Organisation $org, Term $term, ?Division $division = null, ?Jobdesc $jobdesc = null): Membership
    {
        return Membership::create([
            'user_id' => $user->id,
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'division_id' => $division?->id,
            'jobdesc_id' => $jobdesc?->id,
            'status' => 'active',
        ]);
    }

    private function dosen(): static
    {
        return $this->actingAs($this->advisor)->withoutVite();
    }

    private function proker(Organisation $org, Term $term): Proker
    {
        return Proker::create(['organisation_id' => $org->id, 'term_id' => $term->id, 'name' => 'Proker Uji', 'type' => 'new']);
    }

    private function preRegistered(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Budi Santoso',
            'nim' => '2100001',
            'email' => 'budi@student.test',
            'password' => null,
            'activated_at' => null,
        ], $attrs));
    }

    // --- Guards and access ---

    public function test_guest_is_redirected_to_login(): void
    {
        $this->withoutVite()->get('/dosen')->assertRedirect(route('login'));
    }

    public function test_hod_gets_403(): void
    {
        $hod = User::factory()->create();
        $this->member($hod, $this->org, $this->term, null, $this->makeJobdesc($this->org, $this->term, null, 'President', 'hod'));

        $this->actingAs($hod)->withoutVite()->get('/dosen')->assertForbidden();
        $this->actingAs($hod)->withoutVite()->post('/dosen/periode', [])->assertForbidden();
    }

    public function test_advisor_is_dosen_and_lands_on_the_period_page(): void
    {
        $this->actingAs($this->advisor);

        $me = Access::me();
        $this->assertSame('dosen', $me['role']);
        $this->assertSame('Dosen Pembina', $me['label']);
        $this->assertSame('dosen.index', Access::home($me));

        $this->dosen()->get('/dosen')->assertOk()->assertSee('25/26')->assertSee('Tech');
    }

    public function test_dosen_does_not_crash_on_shared_pages(): void
    {
        $this->dosen()->get('/dashboard')->assertRedirect(route('dosen.index'));
        $this->dosen()->get('/proker')->assertOk();
        // Dzacky's request page is HOD/Koordinator only: a plain 403, and the sidebar does not link to it.
        $this->dosen()->get('/request-divisi')->assertForbidden();
    }

    public function test_other_organisation_period_gives_404_on_the_list(): void
    {
        $this->dosen()->get('/dosen?periode='.$this->otherTerm->id)->assertNotFound();
    }

    // --- Create period ---

    public function test_create_period_makes_six_hod_jobdescs_and_is_not_active(): void
    {
        $this->dosen()->post('/dosen/periode', [
            'name' => '26/27',
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-07-31',
        ])->assertSessionHasNoErrors();

        $new = Term::where('organisation_id', $this->org->id)->where('name', '26/27')->firstOrFail();

        $this->assertFalse($new->is_active);
        $this->assertSame(
            Jobdesc::DEFAULT_HOD_TITLES,
            $new->jobdescs()->where('level', 'hod')->whereNull('division_id')->orderBy('id')->pluck('title')->all()
        );
    }

    public function test_create_period_refuses_duplicate_name_in_same_organisation(): void
    {
        $this->dosen()->post('/dosen/periode', [
            'name' => '25/26', 'starts_on' => '2026-08-01', 'ends_on' => '2027-07-31',
        ])->assertSessionHasErrors('name');

        $this->assertSame(1, Term::where('organisation_id', $this->org->id)->count());
    }

    public function test_create_period_refuses_end_before_start_and_bad_name(): void
    {
        $this->dosen()->post('/dosen/periode', [
            'name' => '26/27', 'starts_on' => '2027-08-01', 'ends_on' => '2026-07-31',
        ])->assertSessionHasErrors('ends_on');

        $this->dosen()->post('/dosen/periode', [
            'name' => '2026-27', 'starts_on' => '2026-08-01', 'ends_on' => '2027-07-31',
        ])->assertSessionHasErrors('name');

        $this->assertSame(1, Term::where('organisation_id', $this->org->id)->count());
    }

    public function test_create_period_copies_divisions_and_titles(): void
    {
        $this->makeJobdesc($this->org, $this->term, null, 'Treasurer', 'hod');
        $this->makeJobdesc($this->org, $this->term, null, 'president', 'staff');

        $this->dosen()->post('/dosen/periode', [
            'name' => '26/27',
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-07-31',
            'copy_from' => $this->term->id,
        ])->assertSessionHasNoErrors();

        $new = Term::where('name', '26/27')->firstOrFail();
        $copiedDivision = Division::where('term_id', $new->id)->sole();

        $this->assertSame('Tech', $copiedDivision->name);
        $this->assertNotSame($this->division->id, $copiedDivision->id);
        $this->assertSame(['Staff Tech'], $copiedDivision->jobdescs()->pluck('title')->all());
        // Six defaults plus the extra title; a title that repeats a default is not doubled.
        $this->assertSame([...Jobdesc::DEFAULT_HOD_TITLES, 'Treasurer'], $new->jobdescs()->whereNull('division_id')->orderBy('id')->pluck('title')->all());
    }

    public function test_create_period_cannot_copy_from_another_organisation(): void
    {
        $this->dosen()->post('/dosen/periode', [
            'name' => '26/27',
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-07-31',
            'copy_from' => $this->otherTerm->id,
        ])->assertNotFound();

        $this->assertDatabaseMissing('terms', ['name' => '26/27']);
    }

    // --- Activate ---

    public function test_activate_leaves_exactly_one_active_period_per_organisation(): void
    {
        $next = $this->makeTerm($this->org, '26/27');

        $this->dosen()->post("/dosen/periode/{$next->id}/aktif")->assertSessionHasNoErrors();

        $this->assertTrue($next->fresh()->is_active);
        $this->assertFalse($this->term->fresh()->is_active);
        $this->assertSame(1, Term::where('organisation_id', $this->org->id)->where('is_active', true)->count());
        $this->assertTrue($this->otherTerm->fresh()->is_active, 'other organisation untouched');
    }

    public function test_activate_other_organisation_term_gives_404(): void
    {
        $this->dosen()->post("/dosen/periode/{$this->otherTerm->id}/aktif")->assertNotFound();
    }

    // --- Divisions ---

    public function test_add_division_refuses_duplicate_in_same_period_but_allows_it_in_another(): void
    {
        $this->dosen()->post("/dosen/periode/{$this->term->id}/divisi", ['name' => 'Marketing'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('divisions', ['term_id' => $this->term->id, 'name' => 'Marketing']);

        $this->dosen()->post("/dosen/periode/{$this->term->id}/divisi", ['name' => 'Marketing'])->assertSessionHasErrors('name');

        $next = $this->makeTerm($this->org, '26/27');
        $this->dosen()->post("/dosen/periode/{$next->id}/divisi", ['name' => 'Marketing'])->assertSessionHasNoErrors();
    }

    public function test_rename_division_and_refuse_clash(): void
    {
        $marketing = Division::create(['organisation_id' => $this->org->id, 'term_id' => $this->term->id, 'name' => 'Marketing']);

        $this->dosen()->patch("/dosen/periode/{$this->term->id}/divisi/{$marketing->id}", ['name' => 'Humas'])->assertSessionHasNoErrors();
        $this->assertSame('Humas', $marketing->fresh()->name);

        $this->dosen()->patch("/dosen/periode/{$this->term->id}/divisi/{$marketing->id}", ['name' => 'Tech'])->assertSessionHasErrors('name');
        $this->assertSame('Humas', $marketing->fresh()->name);
    }

    public function test_division_of_another_organisation_gives_404(): void
    {
        $this->dosen()->patch("/dosen/periode/{$this->term->id}/divisi/{$this->otherDivision->id}", ['name' => 'Hack'])->assertNotFound();
        $this->dosen()->delete("/dosen/periode/{$this->term->id}/divisi/{$this->otherDivision->id}")->assertNotFound();
        $this->assertDatabaseHas('divisions', ['id' => $this->otherDivision->id, 'name' => 'Tech']);
    }

    public function test_remove_division_refused_when_it_has_members(): void
    {
        $student = $this->preRegistered();
        $this->member($student, $this->org, $this->term, $this->division, $this->staff);

        $this->dosen()->delete("/dosen/periode/{$this->term->id}/divisi/{$this->division->id}")->assertSessionHasErrors('division');

        $this->assertDatabaseHas('divisions', ['id' => $this->division->id]);
        $this->assertDatabaseHas('jobdescs', ['id' => $this->staff->id]);
    }

    public function test_remove_division_refused_when_a_proker_uses_it(): void
    {
        ProkerDivision::create([
            'proker_id' => $this->proker($this->org, $this->term)->id,
            'division_id' => $this->division->id,
            'name' => 'Tech',
        ]);

        $this->dosen()->delete("/dosen/periode/{$this->term->id}/divisi/{$this->division->id}")->assertSessionHasErrors('division');

        $this->assertDatabaseHas('divisions', ['id' => $this->division->id]);
    }

    public function test_remove_empty_division_and_its_template_jobdescs(): void
    {
        $this->dosen()->delete("/dosen/periode/{$this->term->id}/divisi/{$this->division->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('divisions', ['id' => $this->division->id]);
        $this->assertDatabaseMissing('jobdescs', ['id' => $this->staff->id]);
    }

    // --- New student ---

    public function test_add_new_student_creates_pre_registered_user_and_membership(): void
    {
        $this->dosen()->post("/dosen/periode/{$this->term->id}/mahasiswa", [
            'name' => 'Sari Dewi',
            'nim' => '2200002',
            'email' => 'sari@student.test',
            'division_id' => $this->division->id,
            'jobdesc_id' => $this->staff->id,
        ])->assertSessionHasNoErrors();

        $user = User::where('nim', '2200002')->firstOrFail();

        $this->assertNull($user->password);
        $this->assertNull($user->activated_at);
        $this->assertDatabaseHas('memberships', [
            'user_id' => $user->id,
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'division_id' => $this->division->id,
            'jobdesc_id' => $this->staff->id,
        ]);
    }

    public function test_add_student_never_overwrites_an_existing_account(): void
    {
        $existing = $this->preRegistered(['name' => 'Budi Santoso', 'nim' => '2100001', 'email' => 'budi@student.test']);
        $users = User::count();

        $this->dosen()->post("/dosen/periode/{$this->term->id}/mahasiswa", [
            'name' => 'Nama Lain',
            'nim' => '2100001',
            'email' => 'BUDI@student.test',
            'division_id' => $this->division->id,
            'jobdesc_id' => $this->staff->id,
        ])->assertSessionHasErrors('email');

        $this->assertSame($users, User::count());
        $this->assertSame('Budi Santoso', $existing->fresh()->name);
        $this->assertDatabaseMissing('memberships', ['user_id' => $existing->id]);
    }

    public function test_add_student_refuses_email_of_a_soft_deleted_account(): void
    {
        $gone = $this->preRegistered(['email' => 'gone@student.test', 'nim' => '2100009']);
        $gone->delete();

        $this->dosen()->post("/dosen/periode/{$this->term->id}/mahasiswa", [
            'name' => 'Baru', 'nim' => '2300003', 'email' => 'gone@student.test',
            'division_id' => $this->division->id, 'jobdesc_id' => $this->staff->id,
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['nim' => '2300003']);
    }

    public function test_add_student_refuses_nim_already_in_use(): void
    {
        $this->preRegistered(['nim' => '2100001', 'email' => 'lain@student.test']);

        $this->dosen()->post("/dosen/periode/{$this->term->id}/mahasiswa", [
            'name' => 'Baru', 'nim' => '2100001', 'email' => 'baru@student.test',
            'division_id' => $this->division->id, 'jobdesc_id' => $this->staff->id,
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'baru@student.test']);
    }

    public function test_add_student_refuses_jobdesc_outside_the_chosen_division(): void
    {
        $this->dosen()->post("/dosen/periode/{$this->term->id}/mahasiswa", [
            'name' => 'Baru', 'nim' => '2300004', 'email' => 'x@student.test',
            'division_id' => '', // HOD, but the jobdesc is a division role
            'jobdesc_id' => $this->staff->id,
        ])->assertSessionHasErrors('jobdesc_id');
    }

    public function test_add_student_with_another_organisations_jobdesc_gives_404(): void
    {
        $this->dosen()->post("/dosen/periode/{$this->term->id}/mahasiswa", [
            'name' => 'Baru', 'nim' => '2300005', 'email' => 'y@student.test',
            'division_id' => $this->division->id,
            'jobdesc_id' => $this->otherJobdesc->id,
        ])->assertNotFound();
    }

    public function test_add_student_to_another_organisations_term_gives_404(): void
    {
        $this->dosen()->post("/dosen/periode/{$this->otherTerm->id}/mahasiswa", [
            'name' => 'Baru', 'nim' => '2300006', 'email' => 'z@student.test', 'jobdesc_id' => $this->otherJobdesc->id,
        ])->assertNotFound();
    }

    // --- Carry over ---

    public function test_carry_over_reuses_the_account_and_adds_one_membership(): void
    {
        $returning = $this->preRegistered(['name' => 'Rina', 'nim' => '2000010', 'email' => 'rina@student.test', 'password' => 'x', 'activated_at' => now()]);
        $past = $this->makeTerm($this->org, '24/25');
        $this->member($returning, $this->org, $past);

        $next = $this->makeTerm($this->org, '26/27');
        $nextTech = Division::create(['organisation_id' => $this->org->id, 'term_id' => $next->id, 'name' => 'Tech']);
        $nextStaff = $this->makeJobdesc($this->org, $next, $nextTech, 'Staff Tech', 'staff');
        $users = User::count();

        $this->dosen()->post("/dosen/periode/{$next->id}/mahasiswa/bawa", [
            'user_id' => $returning->id,
            'division_id' => $nextTech->id,
            'jobdesc_id' => $nextStaff->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($users, User::count());
        $this->assertSame(1, Membership::where('user_id', $returning->id)->where('term_id', $next->id)->count());
        $this->assertSame('Rina', $returning->fresh()->name);
        $this->assertNotNull($returning->fresh()->activated_at);
    }

    public function test_carry_over_refuses_student_already_in_the_period(): void
    {
        $student = $this->preRegistered();
        $this->member($student, $this->org, $this->term, $this->division, $this->staff);

        $this->dosen()->post("/dosen/periode/{$this->term->id}/mahasiswa/bawa", [
            'user_id' => $student->id,
            'division_id' => $this->division->id,
            'jobdesc_id' => $this->staff->id,
        ])->assertSessionHasErrors('user_id');

        $this->assertSame(1, Membership::where('user_id', $student->id)->count());
    }

    public function test_carry_over_refuses_a_student_from_another_organisation(): void
    {
        $outsider = $this->preRegistered(['email' => 'out@student.test', 'nim' => '2999999']);
        $this->member($outsider, $this->otherOrg, $this->otherTerm, $this->otherDivision, $this->otherJobdesc);

        $this->dosen()->post("/dosen/periode/{$this->term->id}/mahasiswa/bawa", [
            'user_id' => $outsider->id,
            'division_id' => $this->division->id,
            'jobdesc_id' => $this->staff->id,
        ])->assertNotFound();

        $this->assertDatabaseMissing('memberships', ['user_id' => $outsider->id, 'organisation_id' => $this->org->id]);
    }

    // --- Remove membership from a period ---

    public function test_remove_membership_keeps_the_account(): void
    {
        $student = $this->preRegistered();
        $membership = $this->member($student, $this->org, $this->term, $this->division, $this->staff);
        $earlier = Term::create(['organisation_id' => $this->org->id, 'name' => '20/21', 'starts_on' => '2020-08-01', 'ends_on' => '2021-07-31']);
        $this->member($student, $this->org, $earlier);

        $this->dosen()->delete("/dosen/periode/{$this->term->id}/keanggotaan/{$membership->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('memberships', ['id' => $membership->id]);
        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_remove_membership_refused_when_it_is_the_only_one(): void
    {
        $student = $this->preRegistered();
        $membership = $this->member($student, $this->org, $this->term, $this->division, $this->staff);

        $this->dosen()->delete("/dosen/periode/{$this->term->id}/keanggotaan/{$membership->id}")->assertSessionHasErrors('membership');

        $this->assertDatabaseHas('memberships', ['id' => $membership->id]);
    }

    public function test_remove_membership_refused_when_it_has_proker_assignments(): void
    {
        $student = $this->preRegistered();
        $membership = $this->member($student, $this->org, $this->term, $this->division, $this->staff);
        ProkerAssignment::create([
            'proker_id' => $this->proker($this->org, $this->term)->id,
            'membership_id' => $membership->id,
            'role' => ProkerAssignment::ROLE_MEMBER,
        ]);

        $this->dosen()->delete("/dosen/periode/{$this->term->id}/keanggotaan/{$membership->id}")->assertSessionHasErrors('membership');

        $this->assertDatabaseHas('memberships', ['id' => $membership->id]);
    }

    public function test_remove_membership_of_another_organisation_gives_404(): void
    {
        $outsider = $this->preRegistered(['email' => 'o@student.test', 'nim' => '2888888']);
        $membership = $this->member($outsider, $this->otherOrg, $this->otherTerm, $this->otherDivision, $this->otherJobdesc);

        $this->dosen()->delete("/dosen/periode/{$this->term->id}/keanggotaan/{$membership->id}")->assertNotFound();

        $this->assertDatabaseHas('memberships', ['id' => $membership->id]);
    }
}
