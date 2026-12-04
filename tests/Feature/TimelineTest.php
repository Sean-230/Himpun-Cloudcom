<?php

namespace Tests\Feature;

use App\Models\Proker;
use App\Models\TimelineItem;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimelineTest extends TestCase
{
    use RefreshDatabase;

    // Techfest: Clarissa Tan is HOD, Felicia coordinates Event, Timothy is a member.
    private Proker $proker;

    private TimelineItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        $this->proker = Proker::where('name', 'Techfest UC 2026')->firstOrFail();
        TimelineItem::query()->delete();
        $this->item = $this->proker->timelineItems()->create(['title' => 'Gladi bersih', 'starts_on' => '2026-12-10', 'detail' => 'Kunci aula di pos satpam']);
        $this->withoutVite();
    }

    private function as(string $name): static
    {
        return $this->actingAs(User::where('name', $name)->firstOrFail());
    }

    public function test_everyone_sees_dates_but_detail_is_limited(): void
    {
        $this->proker->timelineItems()->create(['title' => 'Rapat awal', 'starts_on' => '2026-12-01']);
        $link = 'href="'.route('proker.show', $this->proker).'"';

        foreach (['Clarissa Tan', 'Felicia Hartono', 'Timothy Lee'] as $name) {
            $this->as($name)->get('/timeline')->assertOk()
                ->assertSeeInOrder(['Rapat awal', 'Gladi bersih'])
                ->assertSee('Kunci aula di pos satpam')->assertSee($link, false);
        }

        $this->actingAs(User::factory()->create())->get('/timeline')->assertOk()
            ->assertSee('Techfest UC 2026')->assertSee('Gladi bersih')->assertSee('10 ')
            ->assertDontSee('Kunci aula')->assertDontSee($link, false)->assertDontSee('Tambah agenda');

        $dosen = User::factory()->create();
        $this->proker->organisation->update(['advisor_user_id' => $dosen->id]);
        $this->actingAs($dosen)->get('/timeline')->assertOk()
            ->assertSee('Kunci aula di pos satpam')->assertDontSee($link, false)->assertDontSee('Tambah agenda');
    }

    public function test_only_hod_writes(): void
    {
        $url = "/timeline/{$this->proker->id}";
        $data = ['title' => 'Technical meeting', 'starts_on' => '2026-12-08', 'ends_on' => '2026-12-09'];
        $dosen = User::factory()->create();
        $this->proker->organisation->update(['advisor_user_id' => $dosen->id]);

        foreach ([User::where('name', 'Felicia Hartono')->firstOrFail(), User::where('name', 'Timothy Lee')->firstOrFail(), $dosen] as $user) {
            $this->actingAs($user)->post($url, $data)->assertForbidden();
            $this->patch("$url/{$this->item->id}", $data)->assertForbidden();
            $this->delete("$url/{$this->item->id}")->assertForbidden();
        }
        $this->assertDatabaseCount('timeline_items', 1);

        $this->as('Clarissa Tan')->post($url, $data)->assertSessionHasNoErrors()->assertRedirect('/timeline');
        $this->assertDatabaseCount('timeline_items', 2);
        $this->patch("$url/{$this->item->id}", $data)->assertSessionHasNoErrors()->assertRedirect('/timeline');
        $this->assertSame('Technical meeting', $this->item->refresh()->title);
        $this->delete("$url/{$this->item->id}")->assertRedirect('/timeline');
        $this->assertModelMissing($this->item);
    }

    public function test_bad_input_and_foreign_items_are_refused(): void
    {
        $url = "/timeline/{$this->proker->id}";
        $this->as('Clarissa Tan');

        $this->post($url, [])->assertSessionHasErrors(['title', 'starts_on']);
        $this->post($url, ['title' => str_repeat('a', 151), 'starts_on' => '2026-12-08', 'ends_on' => '2026-12-07', 'detail' => str_repeat('a', 1001)])
            ->assertSessionHasErrors(['title', 'ends_on', 'detail']);
        $this->patch("$url/{$this->item->id}", ['title' => 'x', 'starts_on' => 'besok lusa'])->assertSessionHasErrors('starts_on');

        $other = Proker::where('id', '!=', $this->proker->id)->firstOrFail();
        $this->patch("/timeline/{$other->id}/{$this->item->id}", ['title' => 'x', 'starts_on' => '2026-12-08'])->assertNotFound();
        $this->delete("/timeline/{$other->id}/{$this->item->id}")->assertNotFound();
        $this->assertSame('Gladi bersih', $this->item->refresh()->title);
        $this->assertDatabaseCount('timeline_items', 1);
    }
}
