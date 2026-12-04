<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\DemoArchiveSeeder;
use Database\Seeders\OrganisationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    private Proker $proker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, DemoArchiveSeeder::class]);
        $this->proker = Proker::where('name', 'NPLC')->firstOrFail();
        Storage::fake('local');
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    private function as(string $name): static
    {
        return $this->actingAs(User::where('name', $name)->firstOrFail());
    }

    private function upload(array $override = [])
    {
        return $this->post('/berkas', $override + [
            'proker_id' => $this->proker->id, 'type' => 'lpj', 'title' => 'LPJ ../NPLC', 'file' => UploadedFile::fake()->create('a.pdf', 20, 'application/pdf'),
        ]);
    }

    public function test_hod_sees_the_previous_period_first_and_others_are_refused(): void
    {
        $this->get('/berkas')->assertRedirect(route('login'));
        $this->as('Felicia Hartono')->get('/berkas')->assertForbidden();
        $this->upload()->assertForbidden();

        // NPLC overspent: 16.350.000 of 15.000.000.
        $this->as('Clarissa Tan')->get('/berkas')->assertOk()
            ->assertSee('Proker 2024/2025')->assertSee('Company Visit')->assertSee('6 / 6')
            ->assertSee('Rp 15.000.000')->assertSee('Rp 16.350.000')->assertSee('Felicia Hartono');
        $this->get('/berkas?periode='.Term::where('is_active', true)->value('id'))->assertOk()->assertDontSee('Company Visit');
    }

    public function test_the_period_table_shows_each_budget_and_marks_the_one_that_is_over(): void
    {
        $this->assertSame(15000000, $this->proker->budget_limit);

        $this->as('Clarissa Tan')->get('/berkas')->assertOk()->assertSee('Budget')->assertSeeText('Melebihi budget');
        $this->assertSame(1, substr_count($this->get('/berkas')->getContent(), 'Melebihi budget'));
    }

    public function test_coming_periods_and_other_organisations_stay_out(): void
    {
        $org = Organisation::where('slug', 'su-imt')->firstOrFail();
        $later = Term::create(['organisation_id' => $org->id, 'name' => '2030/2031', 'starts_on' => '2030-08-01', 'ends_on' => '2031-07-31', 'is_active' => false]);
        $foreignOrg = Organisation::create(['name' => 'Lain', 'slug' => 'lain', 'type' => 'ukm']);
        $foreign = Term::create(['organisation_id' => $foreignOrg->id, 'name' => 'Asing', 'starts_on' => '2020-08-01', 'ends_on' => '2021-07-31', 'is_active' => false]);
        $secret = Proker::create(['organisation_id' => $foreignOrg->id, 'term_id' => $foreign->id, 'name' => 'Rahasia', 'type' => 'new']);
        $document = Document::create(['proker_id' => $secret->id, 'type' => 'lpj', 'title' => 'X', 'path' => 'documents/x.pdf']);

        $this->as('Clarissa Tan');
        foreach ([$later->id, $foreign->id, 'abc'] as $id) {
            $this->get('/berkas?periode='.$id)->assertNotFound();
        }
        $this->get('/berkas/'.$document->id)->assertNotFound();
        $this->delete('/berkas/'.$document->id)->assertNotFound();
        $this->upload(['proker_id' => $secret->id])->assertSessionHasErrors('proker_id');
        $this->get('/berkas/abc')->assertNotFound();
    }

    public function test_files_are_kept_downloaded_and_deleted(): void
    {
        $this->as('Clarissa Tan');
        $this->upload(['file' => UploadedFile::fake()->create('a.php', 5, 'application/x-php')])->assertSessionHasErrors('file');
        $this->upload()->assertSessionHasNoErrors();

        $document = Document::firstOrFail();
        Storage::disk('local')->assertExists($document->path);
        $this->get('/berkas')->assertSee('LPJ ../NPLC');
        $this->get('/berkas/'.$document->id)->assertOk()->assertDownload('lpj-nplc.pdf');

        $this->delete('/berkas/'.$document->id)->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($document->path);
        $this->assertDatabaseCount('documents', 0);

        $gone = Document::create(['proker_id' => $this->proker->id, 'type' => 'lpj', 'title' => 'Hilang', 'path' => 'documents/none.pdf']);
        $this->get('/berkas/'.$gone->id)->assertRedirect()->assertSessionHasErrors();
    }

    public function test_the_ai_period_summary_sends_no_names_of_people(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Periode ini baik.']]], 'finishReason' => 'STOP']],
        ])]);

        $this->as('Clarissa Tan')->post('/berkas/periode/'.$this->proker->term_id.'/rangkuman')->assertSessionHas('ai_summary', 'Periode ini baik.');
        Http::assertSent(fn ($r) => str_contains($r->body(), 'Company Visit') && str_contains($r->body(), '16.350.000')
            && User::pluck('name')->every(fn ($n) => ! str_contains($r->body(), $n)));

        $this->as('Felicia Hartono')->post('/berkas/periode/'.$this->proker->term_id.'/rangkuman')->assertForbidden();
    }

    public function test_the_archive_seeder_is_repeatable_and_gives_no_access(): void
    {
        $count = Proker::count();
        $this->seed(DemoArchiveSeeder::class);
        $this->assertSame($count, Proker::count());
        $this->assertSame(0, Proker::where('name', 'NPLC')->first()->term->memberships()->where('status', 'active')->count());
    }
}
