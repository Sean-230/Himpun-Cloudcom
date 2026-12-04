<?php

namespace Tests\Feature;

use App\Enums\ProkerStatus;
use App\Models\BudgetEntry;
use App\Models\Proker;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    // Techfest: Clarissa Tan is HOD, Rafael is PJ, Felicia coordinates Event, Timothy is a member.
    private Proker $proker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        $this->proker = Proker::where('name', 'Techfest UC 2026')->firstOrFail();
        $this->proker->budgetEntries()->delete();
        $this->withoutVite();
    }

    private function as(string $name): static
    {
        return $this->actingAs(User::where('name', $name)->firstOrFail());
    }

    private function entry(array $override = []): array
    {
        return $override + ['status' => 'approved', 'kind' => 'actual', 'type' => 'expense', 'category' => 'Konsumsi', 'amount' => 150000];
    }

    public function test_only_the_prokers_koordinator_writes(): void
    {
        $this->as('Felicia Hartono')->post("/anggaran/{$this->proker->id}", $this->entry(['status' => 'approved']))->assertSessionHasNoErrors()->assertRedirect();
        $entry = BudgetEntry::latest('id')->firstOrFail();
        // A Koordinator cannot approve their own entry, not even through the form data.
        $this->assertSame('pending', $entry->status);
        $this->assertSame(User::where('name', 'Felicia Hartono')->value('id'), $entry->recorded_by);
        $this->patch("/anggaran/{$this->proker->id}/{$entry->id}/status", ['status' => 'approved'])->assertForbidden();

        foreach (['Clarissa Tan', 'Rafael Santoso'] as $name) {
            $this->as($name)->get("/anggaran/{$this->proker->id}")->assertOk()->assertSee('Konsumsi')->assertDontSee('Tambah entri');
            $this->post("/anggaran/{$this->proker->id}", $this->entry())->assertForbidden();
            $this->patch("/anggaran/{$this->proker->id}/{$entry->id}", $this->entry())->assertForbidden();
            $this->delete("/anggaran/{$this->proker->id}/{$entry->id}")->assertForbidden();
        }

        $this->as('Timothy Lee')->get('/anggaran')->assertForbidden();
        $this->get("/anggaran/{$this->proker->id}")->assertForbidden();
        $this->post("/anggaran/{$this->proker->id}", $this->entry())->assertForbidden();
        $this->assertDatabaseCount('budget_entries', 1);

        $this->as('Felicia Hartono')->delete("/anggaran/{$this->proker->id}/{$entry->id}")->assertRedirect();
        $this->assertModelMissing($entry);
    }

    public function test_hod_approves_or_rejects_and_approved_entries_are_locked(): void
    {
        $entry = $this->proker->budgetEntries()->create($this->entry(['status' => 'pending']));
        $url = "/anggaran/{$this->proker->id}/{$entry->id}";
        $this->assertSame(0, BudgetEntry::totals($this->proker->budgetEntries()->get())['realisasi']);

        $this->as('Rafael Santoso')->patch("$url/status", ['status' => 'approved'])->assertForbidden();
        $this->as('Clarissa Tan')->patch("$url/status", ['status' => 'x'])->assertSessionHasErrors('status');
        $this->patch("$url/status", ['status' => 'approved'])->assertRedirect();
        $this->assertSame(User::where('name', 'Clarissa Tan')->value('id'), $entry->refresh()->decided_by);
        $this->assertSame(150000, BudgetEntry::totals($this->proker->budgetEntries()->get())['realisasi']);

        $this->as('Felicia Hartono')->patch($url, $this->entry(['amount' => 1]))->assertForbidden();
        $this->delete($url)->assertForbidden();

        $this->as('Clarissa Tan')->patch("$url/status", ['status' => 'rejected'])->assertRedirect();
        // A change after rejection is a new submission.
        $this->as('Felicia Hartono')->patch($url, $this->entry(['amount' => 200000]))->assertSessionHasNoErrors();
        $this->assertSame(['pending', null, 200000], [$entry->refresh()->status, $entry->decided_by, $entry->amount]);
    }

    public function test_totals_and_page_figures(): void
    {
        $this->proker->budgetEntries()->createMany([
            $this->entry(['kind' => 'planned', 'amount' => 1000000]),
            $this->entry(['amount' => 250000]),
            $this->entry(['type' => 'income', 'category' => 'Sponsor', 'amount' => 200000]),
        ]);

        $this->assertSame(
            ['rencana' => 1000000, 'realisasi' => 250000, 'pemasukan' => 200000, 'sisa' => -50000, 'persen' => 25],
            BudgetEntry::totals($this->proker->budgetEntries()->get())
        );
        $this->as('Clarissa Tan')->get("/anggaran/{$this->proker->id}")->assertOk()
            ->assertSee('Rp 1.000.000')->assertSee('25% dari rencana')->assertSee('−Rp 50.000')->assertSee('Tolak');
    }

    public function test_bad_input_and_foreign_rows_are_refused(): void
    {
        $other = Proker::where('id', '!=', $this->proker->id)->whereHas('divisions')->firstOrFail();
        $entry = $other->budgetEntries()->create($this->entry());
        $this->as('Felicia Hartono');

        $this->post("/anggaran/{$this->proker->id}", $this->entry(['amount' => 0, 'kind' => 'x', 'proker_division_id' => $other->divisions()->value('id')]))
            ->assertSessionHasErrors(['amount', 'kind', 'proker_division_id']);
        $this->patch("/anggaran/{$this->proker->id}/{$entry->id}", $this->entry())->assertNotFound();
        $this->delete("/anggaran/{$this->proker->id}/{$entry->id}")->assertNotFound();
        $this->as('Clarissa Tan')->patch("/anggaran/{$this->proker->id}/{$entry->id}/status", ['status' => 'approved'])->assertNotFound();
    }

    public function test_advisor_sees_totals_on_the_period_page_but_cannot_write(): void
    {
        $this->proker->budgetEntries()->create($this->entry(['amount' => 123456]));
        $dosen = User::factory()->create();
        $this->proker->organisation->update(['advisor_user_id' => $dosen->id]);

        $this->actingAs($dosen)->get("/dosen/periode/{$this->proker->term_id}")->assertOk()->assertSee('Rp 123.456');
        $this->post("/anggaran/{$this->proker->id}", $this->entry())->assertForbidden();
    }

    public function test_a_finished_proker_budget_is_hod_only_for_read_and_write(): void
    {
        $entry = $this->proker->budgetEntries()->create($this->entry(['status' => 'pending']));
        $url = "/anggaran/{$this->proker->id}";
        $this->proker->update(['status' => ProkerStatus::Selesai]);

        foreach (['Felicia Hartono', 'Rafael Santoso', 'Timothy Lee'] as $name) {
            $this->as($name)->get($url)->assertForbidden();
            $this->post($url, $this->entry())->assertForbidden();
            $this->patch("$url/{$entry->id}", $this->entry())->assertForbidden();
            $this->delete("$url/{$entry->id}")->assertForbidden();
            $this->patch("$url/batas", ['budget_limit' => 1])->assertForbidden();
        }
        $this->as('Felicia Hartono')->get('/anggaran')->assertForbidden();

        $this->as('Clarissa Tan')->get($url)->assertOk()->assertSee('Konsumsi');
        $this->patch("$url/{$entry->id}/status", ['status' => 'approved'])->assertRedirect();
        $this->patch("$url/batas", ['budget_limit' => 1])->assertRedirect();
    }

    public function test_hod_sets_and_clears_the_limit_and_others_cannot(): void
    {
        $url = "/anggaran/{$this->proker->id}/batas";

        foreach (['Felicia Hartono', 'Rafael Santoso', 'Timothy Lee'] as $name) {
            $this->as($name)->patch($url, ['budget_limit' => 5])->assertForbidden();
        }
        $this->assertNull($this->proker->refresh()->budget_limit);

        $this->as('Clarissa Tan')->patch($url, ['budget_limit' => '15000000'])->assertSessionHasNoErrors()->assertRedirect("/anggaran/{$this->proker->id}");
        $this->assertSame(15000000, $this->proker->refresh()->budget_limit);

        $this->patch($url, ['budget_limit' => 0]);
        $this->assertSame(0, $this->proker->refresh()->budget_limit);

        foreach (['abc', -1, 1.5, 100000000001] as $bad) {
            $this->patch($url, ['budget_limit' => $bad])->assertSessionHasErrors('budget_limit');
        }
        $this->assertSame(0, $this->proker->refresh()->budget_limit);

        $this->patch($url, ['budget_limit' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->proker->refresh()->budget_limit);
    }

    public function test_budget_status_helper_handles_no_limit_zero_and_over(): void
    {
        $this->proker->budgetEntries()->createMany([$this->entry(['amount' => 600]), $this->entry(['kind' => 'planned', 'amount' => 900])]);
        $status = fn (?int $limit) => tap($this->proker, fn ($p) => $p->budget_limit = $limit)->budgetStatus();

        $this->assertSame(['limit' => null, 'realisasi' => 600, 'remaining' => null, 'percent' => null, 'over' => false], $status(null));
        $this->assertSame(['limit' => 0, 'realisasi' => 600, 'remaining' => -600, 'percent' => 100, 'over' => true], $status(0));
        $this->assertSame(['limit' => 600, 'realisasi' => 600, 'remaining' => 0, 'percent' => 100, 'over' => false], $status(600));
        $this->assertSame(['limit' => 500, 'realisasi' => 600, 'remaining' => -100, 'percent' => 120, 'over' => true], $status(500));
        $this->proker->budgetEntries()->delete();
        $this->proker->unsetRelation('budgetEntries');
        $this->assertSame(0, $status(0)['percent']);
    }

    public function test_budget_card_warns_but_never_blocks(): void
    {
        $url = "/anggaran/{$this->proker->id}";
        $this->as('Rafael Santoso')->get($url)->assertOk()->assertSee('Budget belum diatur HOD.')->assertDontSee('Simpan budget');

        $this->proker->update(['budget_limit' => 1000000]);
        $this->proker->budgetEntries()->createMany([$this->entry(['kind' => 'planned', 'amount' => 1200000]), $this->entry(['amount' => 850000])]);
        $this->get($url)->assertOk()->assertSee('Budget dari HOD')->assertSee('Sisa budget')->assertSee('Rp 150.000')
            ->assertSee('85% terpakai')->assertSee('Mendekati budget')->assertSee('Rencana melebihi budget Rp 200.000')
            ->assertSee('role="progressbar"', false)->assertSee('aria-valuenow="85"', false)->assertDontSee('Simpan budget');

        $this->as('Felicia Hartono')->post($url, $this->entry(['amount' => 500000]))->assertSessionHasNoErrors();
        $this->as('Clarissa Tan')->patch("$url/".BudgetEntry::latest('id')->value('id').'/status', ['status' => 'approved'])->assertRedirect();

        $this->get($url)->assertSee('Melebihi budget Rp 350.000')->assertSee('135% terpakai')->assertSee('aria-valuenow="100"', false)
            ->assertSee('style="width: 100%"', false)->assertSee('Budget proker (Rp)')->assertSee('Simpan budget');
        $this->get('/anggaran')->assertOk()->assertSee('Budget')->assertSee('Rp 1.000.000')->assertSee('Melebihi budget');
    }
}
