<?php

namespace Tests\Feature;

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

    // Techfest: Clarissa Tan is HOD, Rafael is Ketupel, Felicia coordinates Event, Timothy is a member.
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
        return $override + ['kind' => 'actual', 'type' => 'expense', 'category' => 'Konsumsi', 'amount' => 150000];
    }

    public function test_hod_and_ketupel_can_add_edit_and_delete(): void
    {
        foreach (['Clarissa Tan', 'Rafael Santoso'] as $name) {
            $this->as($name)->post("/anggaran/{$this->proker->id}", $this->entry())->assertSessionHasNoErrors()->assertRedirect();
            $entry = BudgetEntry::latest('id')->firstOrFail();
            $this->assertSame(User::where('name', $name)->value('id'), $entry->recorded_by);

            $this->patch("/anggaran/{$this->proker->id}/{$entry->id}", $this->entry(['amount' => 200000]))->assertSessionHasNoErrors();
            $this->assertSame(200000, $entry->refresh()->amount);

            $this->delete("/anggaran/{$this->proker->id}/{$entry->id}")->assertRedirect();
            $this->assertModelMissing($entry);
        }
    }

    public function test_koordinator_reads_only_and_members_get_nothing(): void
    {
        $entry = $this->proker->budgetEntries()->create($this->entry());

        $this->as('Felicia Hartono')->get("/anggaran/{$this->proker->id}")->assertOk()->assertSee('Konsumsi')->assertDontSee('Tambah entri');
        $this->get('/anggaran')->assertOk()->assertSee('Techfest UC 2026');
        $this->post("/anggaran/{$this->proker->id}", $this->entry())->assertForbidden();
        $this->delete("/anggaran/{$this->proker->id}/{$entry->id}")->assertForbidden();

        $this->as('Timothy Lee')->get('/anggaran')->assertForbidden();
        $this->get("/anggaran/{$this->proker->id}")->assertForbidden();
        $this->post("/anggaran/{$this->proker->id}", $this->entry())->assertForbidden();
        $this->assertDatabaseCount('budget_entries', 1);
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
            ->assertSee('Rp 1.000.000')->assertSee('25% dari rencana')->assertSee('−Rp 50.000')->assertSee('Tambah entri');
    }

    public function test_bad_input_and_foreign_rows_are_refused(): void
    {
        $other = Proker::where('id', '!=', $this->proker->id)->whereHas('divisions')->firstOrFail();
        $entry = $other->budgetEntries()->create($this->entry());
        $this->as('Clarissa Tan');

        $this->post("/anggaran/{$this->proker->id}", $this->entry(['amount' => 0, 'kind' => 'x', 'proker_division_id' => $other->divisions()->value('id')]))
            ->assertSessionHasErrors(['amount', 'kind', 'proker_division_id']);
        $this->patch("/anggaran/{$this->proker->id}/{$entry->id}", $this->entry())->assertNotFound();
        $this->delete("/anggaran/{$this->proker->id}/{$entry->id}")->assertNotFound();
    }

    public function test_advisor_sees_totals_on_the_period_page_but_cannot_write(): void
    {
        $this->proker->budgetEntries()->create($this->entry(['amount' => 123456]));
        $dosen = User::factory()->create();
        $this->proker->organisation->update(['advisor_user_id' => $dosen->id]);

        $this->actingAs($dosen)->get("/dosen/periode/{$this->proker->term_id}")->assertOk()->assertSee('Rp 123.456');
        $this->post("/anggaran/{$this->proker->id}", $this->entry())->assertForbidden();
    }
}
