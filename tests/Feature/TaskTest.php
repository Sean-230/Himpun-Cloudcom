<?php

namespace Tests\Feature;

use App\Models\ProkerDivision;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    // Techfest: Clarissa Tan is HOD, Felicia coordinates Event, Andreas coordinates Tech, Timothy is a Tech member.
    private ProkerDivision $event;

    private ProkerDivision $tech;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        $this->event = $this->division('Event');
        $this->tech = $this->division('Tech');
        Task::query()->delete();
        $this->withoutVite();
    }

    private function division(string $name): ProkerDivision
    {
        return ProkerDivision::where('name', $name)
            ->whereRelation('proker', 'name', 'Techfest UC 2026')
            ->firstOrFail();
    }

    private function as(string $name): static
    {
        return $this->actingAs(User::where('name', $name)->firstOrFail());
    }

    private function task(ProkerDivision $division, array $override = []): Task
    {
        return Task::create($override + ['proker_id' => $division->proker_id, 'proker_division_id' => $division->id, 'title' => 'Susun rundown']);
    }

    public function test_koordinator_manages_own_division_and_cannot_set_from_hod_or_proker(): void
    {
        $this->as('Felicia Hartono')->post('/todo', [
            'proker_division_id' => $this->event->id,
            'proker_id' => 999,
            'from_hod' => 1,
            'title' => 'Sewa panggung',
            'due_on' => '2026-12-10',
        ])->assertSessionHasNoErrors()->assertRedirect('/todo');

        $task = Task::firstOrFail();
        $this->assertSame([$this->event->proker_id, false, 'todo'], [$task->proker_id, $task->from_hod, $task->status]);
        $this->assertNotNull($task->created_by);

        $this->patch("/todo/{$task->id}", ['title' => 'Sewa tenda', 'due_on' => '2026-12-10', 'from_hod' => 1, 'proker_division_id' => $this->tech->id])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(['Sewa tenda', false, $this->event->id], [$task->refresh()->title, $task->from_hod, $task->proker_division_id]);
        $this->patch("/todo/{$task->id}/status", ['status' => 'doing'])->assertRedirect();
        $this->assertSame('doing', $task->refresh()->status);
        $this->get('/todo')->assertOk()->assertSee('Sewa tenda')->assertSee('Tambah tugas')->assertSee('Hapus tugas');
        $this->delete("/todo/{$task->id}")->assertRedirect();
        $this->assertModelMissing($task);
    }

    public function test_other_divisions_and_members_cannot_write(): void
    {
        $task = $this->task($this->event);

        // Another division's Koordinator, then a plain member.
        foreach (['Andreas Gunawan', 'Timothy Lee'] as $name) {
            $this->as($name)->post('/todo', ['proker_division_id' => $this->event->id, 'title' => 'X', 'due_on' => '2026-12-10'])->assertForbidden();
            $this->patch("/todo/{$task->id}", ['title' => 'X'])->assertForbidden();
            $this->patch("/todo/{$task->id}/status", ['status' => 'done'])->assertForbidden();
            $this->delete("/todo/{$task->id}")->assertForbidden();
        }

        $this->assertDatabaseCount('tasks', 1);
        $this->assertSame(['Susun rundown', 'todo'], [$task->refresh()->title, $task->status]);
    }

    public function test_hod_writes_anywhere_and_koordinator_only_moves_hod_tasks(): void
    {
        $this->as('Clarissa Tan')->post('/todo', ['proker_division_id' => $this->event->id, 'title' => 'Konfirmasi MC', 'due_on' => '2026-12-10'])
            ->assertSessionHasNoErrors();
        $task = Task::firstOrFail();
        $this->assertTrue($task->from_hod);

        $this->as('Felicia Hartono')->get('/todo')->assertSee('Tambahan dari HOD')->assertDontSee('Hapus tugas');
        $this->patch("/todo/{$task->id}", ['title' => 'X'])->assertForbidden();
        $this->delete("/todo/{$task->id}")->assertForbidden();
        $this->patch("/todo/{$task->id}/status", ['status' => 'done'])->assertRedirect();
        $this->assertSame('done', $task->refresh()->status);

        $own = $this->task($this->tech);
        $this->as('Clarissa Tan')->patch("/todo/{$own->id}", ['title' => 'Diubah HOD', 'due_on' => '2026-12-10'])->assertRedirect();
        $this->patch("/todo/{$own->id}/status", ['status' => 'doing'])->assertRedirect();
        $this->assertSame(['Diubah HOD', 'doing', false], [$own->refresh()->title, $own->status, $own->from_hod]);
        $this->delete("/todo/{$task->id}")->assertRedirect();
        $this->assertModelMissing($task);
    }

    public function test_member_reads_only_own_division_and_advisor_is_refused(): void
    {
        $this->task($this->event, ['title' => 'Tugas Event']);
        $this->task($this->tech, ['title' => 'Tugas Tech']);

        $this->as('Timothy Lee')->get('/todo')->assertOk()->assertSee('Tugas Tech')
            ->assertDontSee('Tugas Event')->assertDontSee('Tambah tugas')->assertDontSee('Ubah status');

        $dosen = User::factory()->create();
        $this->event->proker->organisation->update(['advisor_user_id' => $dosen->id]);
        $this->actingAs($dosen)->get('/todo')->assertForbidden();
        $this->post('/todo', ['proker_division_id' => $this->event->id, 'title' => 'X', 'due_on' => '2026-12-10'])->assertForbidden();
    }

    public function test_bad_input_is_refused(): void
    {
        $this->as('Felicia Hartono')->post('/todo', ['title' => str_repeat('a', 151), 'description' => str_repeat('a', 1001), 'due_on' => 'x', 'status' => 'in_review'])
            ->assertSessionHasErrors(['title', 'description', 'due_on', 'status']);
        $this->post('/todo', ['title' => 'Tanpa divisi', 'due_on' => '2026-12-10'])->assertSessionHasErrors('proker_division_id');
        $this->post('/todo', ['title' => 'Tanpa tanggal', 'proker_division_id' => $this->event->id])->assertSessionHasErrors('due_on');
        $task = $this->task($this->event);
        $this->patch("/todo/{$task->id}/status", [])->assertSessionHasErrors('status');
        $this->assertDatabaseCount('tasks', 1);
    }
}
