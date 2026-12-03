<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    /** Logged in as the HOD of SU IMT's active term. */
    private function hod(): static
    {
        $this->actingAsRole('hod');

        return $this->withoutVite();
    }

    private function currentTerm(): Term
    {
        return Organisation::where('slug', 'su-imt')->firstOrFail()->activeTerm;
    }

    private function otherOrg(): Organisation
    {
        return Organisation::create(['name' => 'Lain', 'slug' => 'lain', 'type' => 'himpunan', 'faculty' => 'FT']);
    }

    private function term(Organisation $org, string $name, bool $active = true): Term
    {
        return Term::create([
            'organisation_id' => $org->id,
            'name' => $name,
            'starts_on' => '2024-08-01',
            'ends_on' => '2025-07-31',
            'is_active' => $active,
        ]);
    }

    private function division(Term $term, string $name): Division
    {
        return Division::create(['organisation_id' => $term->organisation_id, 'term_id' => $term->id, 'name' => $name]);
    }

    private function jobdesc(Term $term, string $title, ?Division $division = null, string $level = 'staff'): Jobdesc
    {
        return Jobdesc::create([
            'organisation_id' => $term->organisation_id,
            'term_id' => $term->id,
            'division_id' => $division?->id,
            'title' => $title,
            'level' => $level,
        ]);
    }

    private function member(string $name, Term $term, ?Division $division = null): void
    {
        $user = User::factory()->create(['name' => $name]);

        Membership::create([
            'user_id' => $user->id,
            'organisation_id' => $term->organisation_id,
            'term_id' => $term->id,
            'division_id' => $division?->id,
            'jobdesc_id' => $this->jobdesc($term, 'Staf', $division)->id,
            'status' => 'active',
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/anggota')->assertRedirect(route('login'));
        $this->get('/divisi')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->post('/divisi', ['name' => 'Media'])->assertRedirect(route('login'));
    }

    public function test_non_hod_is_forbidden(): void
    {
        foreach (['koor', 'anggota'] as $role) {
            $this->actingAsRole($role);

            $this->get('/anggota')->assertForbidden();
            $this->get('/divisi')->assertForbidden();
            $this->post('/divisi', ['name' => 'Media'])->assertForbidden();
            $this->post('/jobdesc', ['title' => 'Staf', 'level' => 'staff'])->assertForbidden();
        }
    }

    public function test_admin_redirects_to_dashboard(): void
    {
        $this->hod()->get('/admin')->assertRedirect(route('dashboard'));
    }

    public function test_anggota_lists_only_members_of_the_active_term(): void
    {
        $this->hod();
        $term = $this->currentTerm();
        $tech = Division::where('term_id', $term->id)->where('name', 'Tech')->firstOrFail();
        $this->member('Budi Sama', $term, $tech);

        $oldTerm = $this->term($term->organisation, '2024/2025', false);
        $oldDivision = $this->division($oldTerm, 'Divisi Lama');
        $this->member('Orang Periode Lama', $oldTerm, $oldDivision);
        $this->member('Orang Organisasi Lain', $this->term($this->otherOrg(), '2025/2026'));

        $this->get('/anggota')->assertOk()
            ->assertSee('Budi Sama')
            ->assertDontSee('Orang Periode Lama')
            ->assertDontSee('Orang Organisasi Lain')
            ->assertDontSee('Divisi Lama');

        $this->get('/anggota?division='.$oldDivision->id)->assertOk()->assertDontSee('Orang Periode Lama');
    }

    public function test_divisi_lists_only_this_terms_divisions_and_hod_jobdescs(): void
    {
        $this->hod();
        $term = $this->currentTerm();

        $oldTerm = $this->term($term->organisation, '2024/2025', false);
        $this->division($oldTerm, 'Divisi Lama');
        $this->jobdesc($oldTerm, 'Jabatan Lama', null, 'hod');
        $this->division($this->term($this->otherOrg(), '2025/2026'), 'Divisi Asing');
        $this->jobdesc($term, 'Jabatan Ketua Kini', null, 'hod');

        $this->get('/divisi')->assertOk()
            ->assertSee('Tech')
            ->assertSee('Jabatan Ketua Kini')
            ->assertDontSee('Divisi Lama')
            ->assertDontSee('Jabatan Lama')
            ->assertDontSee('Divisi Asing');
    }

    public function test_hod_adds_division_to_the_active_term(): void
    {
        $this->hod();
        $term = $this->currentTerm();

        $this->post('/divisi', ['name' => 'Media'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('divisions', [
            'name' => 'Media',
            'term_id' => $term->id,
            'organisation_id' => $term->organisation_id,
        ]);
    }

    public function test_division_name_is_unique_only_within_its_term(): void
    {
        $this->hod();
        $term = $this->currentTerm();

        $this->post('/divisi', ['name' => 'Tech'])->assertSessionHasErrors('name');

        $this->division($this->term($term->organisation, '2024/2025', false), 'Event');
        $this->post('/divisi', ['name' => 'Event'])->assertSessionHasNoErrors();
    }

    public function test_hod_renames_division_in_active_term_only(): void
    {
        $this->hod();
        $term = $this->currentTerm();
        $tech = Division::where('term_id', $term->id)->where('name', 'Tech')->firstOrFail();

        $this->patch("/divisi/{$tech->id}", ['name' => 'Teknologi'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('divisions', ['id' => $tech->id, 'name' => 'Teknologi']);

        $oldDivision = $this->division($this->term($term->organisation, '2024/2025', false), 'Divisi Lama');
        $this->patch("/divisi/{$oldDivision->id}", ['name' => 'Ganti'])->assertNotFound();

        $foreign = $this->division($this->term($this->otherOrg(), '2025/2026'), 'Divisi Asing');
        $this->patch("/divisi/{$foreign->id}", ['name' => 'Ganti'])->assertNotFound();

        $this->assertDatabaseMissing('divisions', ['name' => 'Ganti']);
    }

    public function test_hod_adds_jobdesc_to_a_division_of_the_active_term(): void
    {
        $this->hod();
        $term = $this->currentTerm();
        $tech = Division::where('term_id', $term->id)->where('name', 'Tech')->firstOrFail();

        $this->post('/jobdesc', ['division_id' => $tech->id, 'title' => 'Staf Desain', 'level' => 'staff'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('jobdescs', ['title' => 'Staf Desain', 'division_id' => $tech->id, 'term_id' => $term->id]);
    }

    public function test_jobdesc_without_division_key_is_an_hod_jobdesc(): void
    {
        $this->hod();
        $term = $this->currentTerm();

        $this->post('/jobdesc', ['title' => 'Sekretaris Baru', 'level' => 'hod'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('jobdescs', ['title' => 'Sekretaris Baru', 'division_id' => null, 'term_id' => $term->id]);
    }

    public function test_jobdesc_division_must_be_in_the_active_term(): void
    {
        $this->hod();
        $oldDivision = $this->division($this->term($this->currentTerm()->organisation, '2024/2025', false), 'Divisi Lama');

        $this->post('/jobdesc', ['division_id' => $oldDivision->id, 'title' => 'Staf Lama', 'level' => 'staff'])
            ->assertSessionHasErrors('division_id');

        $this->assertDatabaseMissing('jobdescs', ['title' => 'Staf Lama']);
    }

    public function test_hod_edits_jobdesc_in_active_term_only(): void
    {
        $this->hod();
        $term = $this->currentTerm();
        $own = Jobdesc::where('term_id', $term->id)->where('title', 'HOD')->firstOrFail();

        $this->patch("/jobdesc/{$own->id}", ['title' => 'Ketua', 'level' => 'hod'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('jobdescs', ['id' => $own->id, 'title' => 'Ketua']);

        $old = $this->jobdesc($this->term($term->organisation, '2024/2025', false), 'Jabatan Lama', null, 'hod');
        $this->patch("/jobdesc/{$old->id}", ['title' => 'Diganti', 'level' => 'hod'])->assertNotFound();

        $foreign = $this->jobdesc($this->term($this->otherOrg(), '2025/2026'), 'Jabatan Asing', null, 'hod');
        $this->patch("/jobdesc/{$foreign->id}", ['title' => 'Diganti', 'level' => 'hod'])->assertNotFound();

        $this->assertDatabaseMissing('jobdescs', ['title' => 'Diganti']);
    }
}
