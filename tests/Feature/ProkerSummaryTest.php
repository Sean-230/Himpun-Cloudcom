<?php

namespace Tests\Feature;

use App\Enums\ProkerStatus;
use App\Models\BudgetEntry;
use App\Models\Proker;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProkerSummaryTest extends TestCase
{
    use RefreshDatabase;

    private Proker $proker;

    private User $hod;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        $this->proker = Proker::where('name', 'Techfest UC 2026')->firstOrFail();
        $this->hod = User::where('name', 'Clarissa Tan')->firstOrFail();
        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    private function fakeReply(string $stop = 'STOP', int $status = 200): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['thought' => true, 'text' => 'rencana'], ['text' => 'Persiapan berjalan baik.']]],
                'finishReason' => $stop,
            ]],
        ], $status)]);
    }

    public function test_a_blocked_prompt_shows_a_message(): void
    {
        Http::fake(['*' => Http::response(['promptFeedback' => ['blockReason' => 'SAFETY']])]);

        $this->summarise()->assertSessionHas('ai_error')->assertSessionMissing('ai_summary');
    }

    private function summarise()
    {
        return $this->actingAs($this->hod)
            ->from('/proker/'.$this->proker->id)
            ->post('/proker/'.$this->proker->id.'/ringkasan');
    }

    public function test_summary_is_returned_and_no_member_data_is_sent(): void
    {
        $this->fakeReply();

        $this->summarise()->assertSessionHas('ai_summary', 'Persiapan berjalan baik.');

        $member = $this->proker->assignments()->with('membership.user')->firstOrFail()->membership->user;
        Http::assertSent(function ($request) use ($member) {
            $body = $request['contents'][0]['parts'][0]['text'];

            return $request->hasHeader('x-goog-api-key', 'test-key')
                && str_ends_with($request->url(), '/models/gemini-3.5-flash-lite:generateContent')
                && str_contains($body, 'Techfest UC 2026')
                && ! str_contains($body, $member->name)
                && ! str_contains($body, $member->email);
        });
    }

    public function test_a_finished_proker_is_evaluated_and_budget_follows_access(): void
    {
        $this->fakeReply();
        $this->proker->update(['status' => ProkerStatus::Selesai]);
        BudgetEntry::create(['proker_id' => $this->proker->id, 'kind' => 'actual', 'type' => 'expense', 'category' => 'Venue', 'amount' => 7654321, 'status' => 'approved']);
        $sent = fn (bool $budget) => Http::assertSent(fn ($r) => str_contains($r['systemInstruction']['parts'][0]['text'], 'mengevaluasi')
            && str_contains($r['contents'][0]['parts'][0]['text'], 'To-do selesai') && str_contains($r['contents'][0]['parts'][0]['text'], 'Rp 7.654.321') === $budget);

        $this->summarise()->assertSessionHas('ai_summary');
        $sent(true);
        $this->get('/proker')->assertSee('Proker selesai')->assertSee('Techfest UC 2026');

        // A plain member may not read the budget, so it is not sent for them either.
        $member = User::where('name', 'Timothy Lee')->firstOrFail();
        $this->actingAs($member)->post('/proker/'.$this->proker->id.'/ringkasan')->assertSessionHas('ai_summary');
        $sent(false);
        $this->get('/proker')->assertDontSee('Proker selesai');
    }

    public function test_refusal_and_api_errors_show_a_message(): void
    {
        $this->fakeReply('SAFETY');
        $this->summarise()->assertSessionHas('ai_error')->assertSessionMissing('ai_summary');

        Http::swap(new Factory);
        $this->fakeReply('STOP', 500);
        $this->summarise()->assertSessionHas('ai_error')->assertSessionMissing('ai_summary');
    }

    public function test_without_a_key_the_feature_is_hidden(): void
    {
        config(['services.gemini.key' => null]);

        $this->summarise()->assertNotFound();
        $this->get('/proker/'.$this->proker->id)->assertOk()->assertDontSee('Ringkasan AI');
    }

    public function test_someone_outside_the_proker_is_refused(): void
    {
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->post('/proker/'.$this->proker->id.'/ringkasan')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->post('/proker/'.$this->proker->id.'/ringkasan')->assertRedirect(route('login'));
    }
}
