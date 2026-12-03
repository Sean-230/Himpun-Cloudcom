<?php

namespace Tests\Feature;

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
        config(['services.anthropic.key' => 'test-key']);
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    private function fakeReply(string $stop = 'end_turn', int $status = 200): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => 'Persiapan berjalan baik.']],
            'stop_reason' => $stop,
        ], $status)]);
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
            $body = $request['messages'][0]['content'];

            return $request->hasHeader('x-api-key', 'test-key')
                && str_contains($body, 'Techfest UC 2026')
                && ! str_contains($body, $member->name)
                && ! str_contains($body, $member->email);
        });
    }

    public function test_refusal_and_api_errors_show_a_message(): void
    {
        $this->fakeReply('refusal');
        $this->summarise()->assertSessionHas('ai_error')->assertSessionMissing('ai_summary');

        Http::swap(new Factory);
        $this->fakeReply('end_turn', 500);
        $this->summarise()->assertSessionHas('ai_error')->assertSessionMissing('ai_summary');
    }

    public function test_without_a_key_the_feature_is_hidden(): void
    {
        config(['services.anthropic.key' => null]);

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
