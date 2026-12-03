<?php

namespace Tests\Feature;

use App\Enums\ProkerStatus;
use App\Models\Division;
use App\Models\DivisionRequest;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DosenStudentTest extends TestCase
{
    use RefreshDatabase;

    private User $advisor;

    private Organisation $org;

    private Term $term;

    private Division $division;

    private Jobdesc $staff;

    private Organisation $otherOrg;

    private Term $otherTerm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->advisor = User::factory()->create(['name' => 'Dr. Dosen']);
        $this->org = $this->makeOrg('su-imt', $this->advisor);
        $this->term = $this->makeTerm($this->org, '25/26', true);
        $this->division = Division::create(['organisation_id' => $this->org->id, 'term_id' => $this->term->id, 'name' => 'Tech']);
        $this->staff = Jobdesc::create(['organisation_id' => $this->org->id, 'term_id' => $this->term->id, 'division_id' => $this->division->id, 'title' => 'Staff Tech', 'level' => 'staff']);

        $otherAdvisor = User::factory()->create();
        $this->otherOrg = $this->makeOrg('other-org', $otherAdvisor);
        $this->otherTerm = $this->makeTerm($this->otherOrg, '25/26', true);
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

    private function student(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Budi Santoso',
            'nim' => '2100001',
            'email' => 'budi@student.test',
            'password' => 'rahasia-lama-1',
            'activated_at' => now(),
        ], $attrs));
    }

    private function member(User $user, ?Organisation $org = null, ?Term $term = null, ?Division $division = null, ?Jobdesc $jobdesc = null, string $status = 'active'): Membership
    {
        $org ??= $this->org;
        $term ??= $org->id === $this->org->id ? $this->term : $this->otherTerm;

        return Membership::create([
            'user_id' => $user->id,
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'division_id' => $division?->id,
            'jobdesc_id' => $jobdesc?->id,
            'status' => $status,
        ]);
    }

    private function dosen(): static
    {
        return $this->actingAs($this->advisor)->withoutVite();
    }

    private function proker(Organisation $org, Term $term, string $name, ProkerStatus $status = ProkerStatus::Berjalan): Proker
    {
        return Proker::create(['organisation_id' => $org->id, 'term_id' => $term->id, 'name' => $name, 'type' => 'new', 'status' => $status]);
    }

    private function assign(Proker $proker, Membership $membership, string $role = ProkerAssignment::ROLE_KETUPEL): ProkerAssignment
    {
        return ProkerAssignment::create(['proker_id' => $proker->id, 'membership_id' => $membership->id, 'role' => $role]);
    }

    // --- Access ---

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dosen.mahasiswa.index'))->assertRedirect(route('login'));
    }

    public function test_student_without_dosen_role_gets_403(): void
    {
        $budi = $this->student();
        $this->member($budi, jobdesc: $this->staff, division: $this->division);

        $this->actingAs($budi)->withoutVite()->get(route('dosen.mahasiswa.index'))->assertForbidden();
    }

    // --- List and search ---

    public function test_list_shows_only_students_of_the_advised_organisation(): void
    {
        $budi = $this->student();
        $this->member($budi, jobdesc: $this->staff, division: $this->division);

        $siti = $this->student(['name' => 'Siti Lain', 'nim' => '2100009', 'email' => 'siti@other.test']);
        $this->member($siti, $this->otherOrg);

        $this->dosen()->get(route('dosen.mahasiswa.index'))
            ->assertOk()
            ->assertSeeText('Budi Santoso')
            ->assertDontSeeText('Siti Lain');
    }

    public function test_search_matches_name_nim_and_email_case_insensitively(): void
    {
        $budi = $this->student();
        $this->member($budi, jobdesc: $this->staff, division: $this->division);

        $siti = $this->student(['name' => 'Siti Rahma', 'nim' => '2100002', 'email' => 'siti@student.test']);
        $this->member($siti, jobdesc: $this->staff, division: $this->division);

        $this->dosen()->get(route('dosen.mahasiswa.index', ['q' => 'BUDI']))
            ->assertSeeText('Budi Santoso')->assertDontSeeText('Siti Rahma');

        $this->dosen()->get(route('dosen.mahasiswa.index', ['q' => '2100002']))
            ->assertSeeText('Siti Rahma')->assertDontSeeText('Budi Santoso');

        $this->dosen()->get(route('dosen.mahasiswa.index', ['q' => 'SITI@STUDENT']))
            ->assertSeeText('Siti Rahma')->assertDontSeeText('Budi Santoso');
    }

    public function test_list_keeps_soft_deleted_students_visible_as_dinonaktifkan(): void
    {
        $budi = $this->student();
        $this->member($budi, jobdesc: $this->staff, division: $this->division, status: 'alumni');
        $budi->delete();

        $this->dosen()->get(route('dosen.mahasiswa.index'))
            ->assertOk()
            ->assertSeeText('Budi Santoso')
            ->assertSeeText('Dinonaktifkan');
    }

    // --- Detail ---

    public function test_detail_shows_memberships_and_prokers_of_this_organisation_only(): void
    {
        $budi = $this->student();
        $past = $this->makeTerm($this->org, '24/25');
        $this->member($budi, term: $past, division: $this->division, jobdesc: $this->staff, status: 'alumni');
        $this->member($budi, jobdesc: $this->staff, division: $this->division);
        $this->member($budi, $this->otherOrg);

        $active = $this->proker($this->org, $this->term, 'Proker Berjalan Uji');
        $done = $this->proker($this->org, $past, 'Proker Selesai Uji', ProkerStatus::Selesai);
        $foreign = $this->proker($this->otherOrg, $this->otherTerm, 'Proker Organisasi Lain');

        $this->assign($active, Membership::where('user_id', $budi->id)->where('organisation_id', $this->org->id)->where('term_id', $this->term->id)->firstOrFail());
        $this->assign($done, Membership::where('user_id', $budi->id)->where('term_id', $past->id)->firstOrFail(), ProkerAssignment::ROLE_MEMBER);
        $this->assign($foreign, Membership::where('user_id', $budi->id)->where('organisation_id', $this->otherOrg->id)->firstOrFail());

        $this->dosen()->get(route('dosen.mahasiswa.show', $budi))
            ->assertOk()
            ->assertSeeText('24/25')
            ->assertSeeText('Staff Tech')
            ->assertSeeText('Proker Berjalan Uji')
            ->assertSeeText('Proker Selesai Uji')
            ->assertDontSeeText('Proker Organisasi Lain');
    }

    public function test_detail_is_404_for_a_user_outside_the_organisation(): void
    {
        $outsider = $this->student(['email' => 'outsider@other.test', 'nim' => '2100555']);
        $this->member($outsider, $this->otherOrg);

        $this->dosen()->get(route('dosen.mahasiswa.show', $outsider))->assertNotFound();
    }

    public function test_detail_is_404_for_a_user_without_any_membership(): void
    {
        $stranger = $this->student(['email' => 'stranger@test.test', 'nim' => '2100556']);

        $this->dosen()->get(route('dosen.mahasiswa.show', $stranger))->assertNotFound();
    }

    public function test_detail_still_renders_for_a_soft_deleted_student(): void
    {
        $budi = $this->student();
        $this->member($budi, jobdesc: $this->staff, division: $this->division);
        $this->assign($this->proker($this->org, $this->term, 'Proker Riwayat'), Membership::where('user_id', $budi->id)->firstOrFail());
        $budi->delete();

        $this->dosen()->get(route('dosen.mahasiswa.show', $budi))
            ->assertOk()
            ->assertSeeText('Proker Riwayat')
            ->assertSeeText('Dinonaktifkan');
    }

    // --- Reset password ---

    public function test_reset_clears_password_activation_and_only_this_users_sessions(): void
    {
        $budi = $this->student();
        $budi->forceFill(['remember_token' => 'token-lama'])->save();
        $this->member($budi, jobdesc: $this->staff, division: $this->division);
        $other = $this->student(['name' => 'Lain', 'nim' => '2100003', 'email' => 'lain@student.test']);
        $this->member($other, jobdesc: $this->staff, division: $this->division);

        $this->insertSession('sesi-budi', $budi->id);
        $this->insertSession('sesi-lain', $other->id);

        $this->dosen()->post(route('dosen.mahasiswa.reset-password', $budi))
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();

        $budi->refresh();
        $this->assertNull($budi->password);
        $this->assertNull($budi->activated_at);
        $this->assertNotSame('token-lama', $budi->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-budi']);
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-lain']);
        $this->assertDatabaseHas('memberships', ['user_id' => $budi->id, 'organisation_id' => $this->org->id]);
    }

    public function test_reset_student_can_claim_the_account_again_via_register(): void
    {
        $budi = $this->student();
        $this->member($budi, jobdesc: $this->staff, division: $this->division);

        $this->dosen()->post(route('dosen.mahasiswa.reset-password', $budi))->assertSessionHasNoErrors();

        // Drop the advisor's login so /register behaves like a guest request.
        $this->app['auth']->forgetGuards();
        $this->post('/register', [
            'name' => 'Budi Santoso',
            'nim' => '2100001',
            'email' => 'budi@student.test',
            'password' => 'kata-sandi-baru-1',
            'password_confirmation' => 'kata-sandi-baru-1',
        ]);

        $budi->refresh();
        $this->assertNotNull($budi->activated_at);
        $this->assertNotNull($budi->password);
    }

    public function test_reset_is_404_for_a_user_outside_the_organisation(): void
    {
        $outsider = $this->student(['email' => 'outsider@other.test', 'nim' => '2100555']);
        $this->member($outsider, $this->otherOrg);

        $this->dosen()->post(route('dosen.mahasiswa.reset-password', $outsider))->assertNotFound();
        $this->assertNotNull($outsider->refresh()->password);
    }

    public function test_reset_is_refused_for_the_dosen_themself(): void
    {
        $this->advisor->update(['password' => 'rahasia-dosen-1', 'activated_at' => now()]);
        $this->member($this->advisor, jobdesc: $this->staff, division: $this->division);
        $hash = $this->advisor->refresh()->password;

        $this->dosen()->post(route('dosen.mahasiswa.reset-password', $this->advisor))->assertSessionHasErrors('student');

        $this->assertSame($hash, $this->advisor->refresh()->password);
        $this->assertNotNull($this->advisor->activated_at);
    }

    public function test_reset_is_refused_for_another_organisations_advisor(): void
    {
        $coAdvisor = User::factory()->create(['password' => 'rahasia-dosen-1']);
        $this->member($coAdvisor, jobdesc: $this->staff, division: $this->division);
        $this->otherOrg->update(['advisor_user_id' => $coAdvisor->id]);
        $hash = $coAdvisor->refresh()->password;

        $this->dosen()->post(route('dosen.mahasiswa.reset-password', $coAdvisor))->assertSessionHasErrors('student');

        $this->assertSame($hash, $coAdvisor->refresh()->password);
    }

    public function test_reset_is_refused_for_a_student_who_also_belongs_to_another_organisation(): void
    {
        $budi = $this->student();
        $this->member($budi, jobdesc: $this->staff, division: $this->division);
        $this->member($budi, $this->otherOrg);

        $this->dosen()->post(route('dosen.mahasiswa.reset-password', $budi))->assertSessionHasErrors('student');

        $this->assertNotNull($budi->refresh()->password);
        $this->assertNotNull($budi->activated_at);
    }

    // --- Smart delete ---

    public function test_delete_hard_removes_a_student_with_no_history(): void
    {
        $budi = $this->student();
        $budiMembership = $this->member($budi, jobdesc: $this->staff, division: $this->division);
        $other = $this->student(['name' => 'Lain', 'nim' => '2100003', 'email' => 'lain@student.test']);
        $this->member($other, jobdesc: $this->staff, division: $this->division);

        $this->dosen()->delete(route('dosen.mahasiswa.destroy', $budi))
            ->assertRedirect(route('dosen.mahasiswa.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $budi->id]);
        $this->assertDatabaseMissing('memberships', ['id' => $budiMembership->id]);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('memberships', ['user_id' => $other->id]);
    }

    public function test_delete_soft_deletes_a_student_with_a_proker_assignment_and_keeps_history(): void
    {
        $budi = $this->student();
        $membership = $this->member($budi, jobdesc: $this->staff, division: $this->division);
        $proker = $this->proker($this->org, $this->term, 'Proker Riwayat');
        $assignment = $this->assign($proker, $membership);

        $this->dosen()->delete(route('dosen.mahasiswa.destroy', $budi))->assertSessionHas('success');

        $budi->refresh();
        $this->assertNotNull($budi->deleted_at);
        $this->assertDatabaseHas('memberships', ['id' => $membership->id, 'status' => 'alumni']);
        $this->assertDatabaseHas('proker_assignments', ['id' => $assignment->id]);
        $this->assertDatabaseHas('prokers', ['id' => $proker->id]);
    }

    public function test_delete_soft_deletes_for_every_kind_of_history_row(): void
    {
        $proker = $this->proker($this->org, $this->term, 'Proker Uji');
        $fromDivision = DB::table('proker_divisions')->insertGetId(['proker_id' => $proker->id, 'name' => 'Acara', 'created_at' => now(), 'updated_at' => now()]);
        $toDivision = DB::table('proker_divisions')->insertGetId(['proker_id' => $proker->id, 'name' => 'Dana', 'created_at' => now(), 'updated_at' => now()]);
        $vacancy = DB::table('oprec_vacancies')->insertGetId(['proker_id' => $proker->id, 'title' => 'Staff', 'created_at' => now(), 'updated_at' => now()]);

        $cases = [
            'division request' => function (User $u, Membership $m) use ($proker, $fromDivision, $toDivision) {
                DivisionRequest::create([
                    'proker_id' => $proker->id,
                    'from_proker_division_id' => $fromDivision,
                    'to_proker_division_id' => $toDivision,
                    'from_user_id' => $u->id,
                    'to_user_id' => $this->advisor->id,
                    'title' => 'Minta bantuan',
                    'due_on' => '2026-12-20',
                ]);
            },
            'oprec applicant' => fn (User $u) => DB::table('oprec_applicants')->insert(['oprec_vacancy_id' => $vacancy, 'user_id' => $u->id, 'created_at' => now(), 'updated_at' => now()]),
            'budget entry' => fn (User $u) => DB::table('budget_entries')->insert(['proker_id' => $proker->id, 'kind' => 'planned', 'type' => 'expense', 'category' => 'Konsumsi', 'amount' => 1000, 'recorded_by' => $u->id, 'created_at' => now(), 'updated_at' => now()]),
            'document' => fn (User $u) => DB::table('documents')->insert(['proker_id' => $proker->id, 'type' => 'proposal', 'title' => 'Proposal', 'path' => 'docs/p.pdf', 'uploaded_by' => $u->id, 'created_at' => now(), 'updated_at' => now()]),
            'intern' => fn (User $u, Membership $m) => DB::table('interns')->insert(['membership_id' => $m->id, 'cohort' => '2026', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]),
        ];

        foreach ($cases as $label => $seed) {
            $student = $this->student(['name' => 'Kasus '.$label, 'nim' => 'NIM-'.md5($label), 'email' => md5($label).'@student.test']);
            $membership = $this->member($student, jobdesc: $this->staff, division: $this->division);
            $seed($student, $membership);

            $this->dosen()->delete(route('dosen.mahasiswa.destroy', $student))->assertSessionHas('success');

            $this->assertNotNull($student->refresh()->deleted_at, "Soft delete expected for {$label}");
            $this->assertDatabaseHas('memberships', ['id' => $membership->id, 'status' => 'alumni']);
        }

        $this->assertSame(5, DB::table('memberships')->where('status', 'alumni')->count());
    }

    public function test_soft_delete_keeps_every_history_row_and_pages_still_render(): void
    {
        $budi = $this->student();
        $membership = $this->member($budi, jobdesc: $this->staff, division: $this->division);
        $proker = $this->proker($this->org, $this->term, 'Proker Riwayat');
        $this->assign($proker, $membership);
        $vacancy = DB::table('oprec_vacancies')->insertGetId(['proker_id' => $proker->id, 'title' => 'Staff', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('oprec_applicants')->insert(['oprec_vacancy_id' => $vacancy, 'user_id' => $budi->id, 'created_at' => now(), 'updated_at' => now()]);

        $counts = fn () => [
            'memberships' => DB::table('memberships')->count(),
            'proker_assignments' => DB::table('proker_assignments')->count(),
            'oprec_applicants' => DB::table('oprec_applicants')->count(),
            'prokers' => DB::table('prokers')->count(),
        ];
        $before = $counts();

        $this->dosen()->delete(route('dosen.mahasiswa.destroy', $budi));

        $this->assertSame($before, $counts());

        // Pages that list students or periods must still render after a soft delete.
        $this->dosen()->get(route('dosen.index'))->assertOk();
        $this->dosen()->get(route('dosen.mahasiswa.index'))->assertOk();
        $this->dosen()->get(route('dosen.mahasiswa.show', $budi))->assertOk()->assertSeeText('Proker Riwayat');
    }

    public function test_delete_is_refused_for_the_dosen_themself(): void
    {
        $this->member($this->advisor, jobdesc: $this->staff, division: $this->division);

        $this->dosen()->delete(route('dosen.mahasiswa.destroy', $this->advisor))->assertSessionHasErrors('student');

        $this->assertNull($this->advisor->refresh()->deleted_at);
        $this->assertDatabaseHas('users', ['id' => $this->advisor->id]);
    }

    public function test_delete_is_refused_for_another_organisations_advisor(): void
    {
        $coAdvisor = User::factory()->create();
        $this->member($coAdvisor, jobdesc: $this->staff, division: $this->division);
        $this->otherOrg->update(['advisor_user_id' => $coAdvisor->id]);

        $this->dosen()->delete(route('dosen.mahasiswa.destroy', $coAdvisor))->assertSessionHasErrors('student');

        $this->assertDatabaseHas('users', ['id' => $coAdvisor->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('memberships', ['user_id' => $coAdvisor->id, 'organisation_id' => $this->org->id]);
    }

    public function test_delete_is_refused_for_a_student_who_also_belongs_to_another_organisation(): void
    {
        $budi = $this->student();
        $membership = $this->member($budi, jobdesc: $this->staff, division: $this->division);
        $this->member($budi, $this->otherOrg);

        $this->dosen()->delete(route('dosen.mahasiswa.destroy', $budi))->assertSessionHasErrors('student');

        $this->assertDatabaseHas('users', ['id' => $budi->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('memberships', ['id' => $membership->id, 'status' => 'active']);
    }

    public function test_delete_is_refused_for_an_already_deactivated_student(): void
    {
        $budi = $this->student();
        $this->member($budi, jobdesc: $this->staff, division: $this->division, status: 'alumni');
        $budi->delete();

        $this->dosen()->delete(route('dosen.mahasiswa.destroy', $budi))->assertSessionHasErrors('student');
        $this->dosen()->post(route('dosen.mahasiswa.reset-password', $budi))->assertSessionHasErrors('student');
    }

    public function test_delete_is_404_for_a_user_outside_the_organisation(): void
    {
        $outsider = $this->student(['email' => 'outsider@other.test', 'nim' => '2100555']);
        $this->member($outsider, $this->otherOrg);

        $this->dosen()->delete(route('dosen.mahasiswa.destroy', $outsider))->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $outsider->id, 'deleted_at' => null]);
    }

    // --- Page markup ---

    public function test_actions_have_a_confirm_dialog_and_a_csrf_token(): void
    {
        $budi = $this->student();
        $this->member($budi, jobdesc: $this->staff, division: $this->division);

        $this->dosen()->get(route('dosen.mahasiswa.show', $budi))
            ->assertOk()
            ->assertSee('onsubmit="return confirm(', false)
            ->assertSee('name="_token"', false);
    }

    private function insertSession(string $id, int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'payload' => 'x',
            'last_activity' => time(),
        ]);
    }
}
