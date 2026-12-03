<?php

namespace Tests\Feature;

use App\Enums\ProkerStatus;
use App\Models\Proker;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    private function createProker(string $name, \DateTimeInterface $hariH, ProkerStatus $status = ProkerStatus::Berjalan): Proker
    {
        $term = Term::where('is_active', true)->firstOrFail();

        return Proker::create([
            'organisation_id' => $term->organisation_id,
            'term_id' => $term->id,
            'name' => $name,
            'type' => 'new',
            'status' => $status,
            'starts_on' => $hariH->format('Y-m-d'),
        ]);
    }

    public function test_hod_sees_an_empty_dashboard_when_there_are_no_prokers(): void
    {
        $this->actingAsRole('hod');

        $this->withoutVite()->get('/dashboard')->assertOk()
            ->assertSee('Belum ada proker di periode ini')
            ->assertSee('Belum ada data anggaran')
            ->assertSee('Belum ada Hari-H yang akan datang')
            ->assertSee('belum ada yang terlambat');
    }

    public function test_seeded_dashboard_shows_real_prokers_and_divisions(): void
    {
        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        $this->actingAs(User::where('name', 'Clarissa Tan')->firstOrFail());

        $this->withoutVite()->get('/dashboard')->assertOk()
            ->assertSee('Techfest UC 2026')
            ->assertSee('IMT Orientation Camp')
            ->assertSee('Koordinator: Andreas Gunawan')
            ->assertDontSee('Belum ada proker di periode ini');
    }

    public function test_budget_comes_from_recorded_expenses(): void
    {
        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        $this->actingAs(User::where('name', 'Clarissa Tan')->firstOrFail());
        $techfest = Proker::where('name', 'Techfest UC 2026')->firstOrFail();

        foreach ([['planned', 48_500_000], ['actual', 26_850_000]] as [$kind, $amount]) {
            DB::table('budget_entries')->insert([
                'proker_id' => $techfest->id, 'kind' => $kind, 'type' => 'expense', 'category' => 'Uji',
                'amount' => $amount, 'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->withoutVite()->get('/dashboard')->assertOk()
            ->assertSee('Dalam juta rupiah')
            ->assertSee('48,5')
            ->assertSee('Rp 26.850.000')
            ->assertSee('55%');
    }

    public function test_a_proker_created_in_the_database_appears_on_the_dashboard(): void
    {
        $this->actingAsRole('hod');
        $this->createProker('Proker Uji Dashboard', now()->addDays(4));

        $this->withoutVite()->get('/dashboard')->assertOk()
            ->assertSee('Proker Uji Dashboard')
            ->assertSee('Hari-H Proker Uji Dashboard')
            ->assertSee('4 hari lagi');
    }

    public function test_a_past_hari_h_is_not_counted_down(): void
    {
        $this->actingAsRole('hod');
        $this->createProker('Proker Lewat Uji', now()->subDays(3));

        $this->withoutVite()->get('/dashboard')->assertOk()
            ->assertSee('Proker Lewat Uji')
            ->assertDontSee('Hari-H Proker Lewat Uji')
            ->assertDontSee('-3 hari')
            ->assertDontSee('hari ini');
    }
}
