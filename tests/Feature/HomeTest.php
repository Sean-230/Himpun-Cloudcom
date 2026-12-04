<?php

namespace Tests\Feature;

use App\Models\DivisionRequest;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\Task;
use App\Models\TimelineItem;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    // Techfest: Rafael is Ketupel, Felicia leads Event, Andreas leads Tech (Timothy in it), Bryan leads Inventory.
    private Proker $proker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        $this->proker = Proker::where('name', 'Techfest UC 2026')->firstOrFail();
        $this->withoutVite();
    }

    private function user(string $name): User
    {
        return User::where('name', $name)->firstOrFail();
    }

    private function division(string $name): ProkerDivision
    {
        return $this->proker->divisions()->where('name', $name)->firstOrFail();
    }

    private function home(User $user)
    {
        return $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_requests_are_shown_to_both_divisions_and_the_ketupel_only(): void
    {
        DivisionRequest::create([
            'proker_id' => $this->proker->id,
            'from_proker_division_id' => $this->division('Event')->id,
            'to_proker_division_id' => $this->division('Tech')->id,
            'from_user_id' => $this->user('Felicia Hartono')->id,
            'to_user_id' => $this->user('Andreas Gunawan')->id,
            'title' => 'Pinjam 2 meja panjang',
            'due_on' => '2999-01-01',
        ]);
        $outsider = User::whereHas('memberships', fn ($m) => $m->whereIn('id', ProkerAssignment::select('membership_id')))
            ->whereDoesntHave('memberships', fn ($m) => $m->whereIn('id', ProkerAssignment::where('proker_id', $this->proker->id)->select('membership_id')))
            ->firstOrFail();

        $this->home($this->user('Timothy Lee'))->assertSee('Pinjam 2 meja panjang')->assertSee('>Masuk</span>', false)->assertDontSee('>Keluar</span>', false)->assertDontSee('Buka request divisi');
        $this->home($this->user('Felicia Hartono'))->assertSee('Pinjam 2 meja panjang')->assertSee('>Keluar</span>', false)->assertSee('Buka request divisi');
        $this->home($this->user('Rafael Santoso'))->assertSee('Pinjam 2 meja panjang');
        $this->home($this->user('Bryan Santoso'))->assertDontSee('Pinjam 2 meja panjang');
        $this->home($outsider)->assertDontSee('Pinjam 2 meja panjang');
    }

    public function test_todo_and_timeline_show_only_what_is_still_open(): void
    {
        $task = ['proker_id' => $this->proker->id, 'proker_division_id' => $this->division('Tech')->id, 'created_by' => $this->user('Andreas Gunawan')->id];
        Task::create($task + ['title' => 'Siapkan server', 'from_hod' => true]);
        Task::create($task + ['title' => 'Sudah beres', 'status' => 'done']);
        Task::create(['proker_division_id' => $this->division('Event')->id, 'title' => 'Urusan Event'] + $task);

        $item = ['proker_id' => $this->proker->id];
        TimelineItem::create($item + ['title' => 'Gladi bersih', 'starts_on' => today()->toDateString(), 'detail' => 'Rahasia panitia']);
        TimelineItem::create($item + ['title' => 'Masih berlangsung', 'starts_on' => today()->subDays(3)->toDateString(), 'ends_on' => today()->toDateString()]);
        TimelineItem::create($item + ['title' => 'Sudah lewat', 'starts_on' => today()->subDay()->toDateString()]);

        $this->home($this->user('Timothy Lee'))
            ->assertSee('Siapkan server')->assertSee('Tambahan dari HOD')
            ->assertDontSee('Sudah beres')->assertDontSee('Urusan Event')
            ->assertSee('Gladi bersih')->assertSee('Masih berlangsung')
            ->assertDontSee('Sudah lewat')->assertDontSee('Rahasia panitia')
            ->assertSee('Anggota Tech')->assertSee('Techfest UC 2026');
    }

    public function test_a_member_without_work_sees_empty_states(): void
    {
        ProkerAssignment::query()->delete();

        $this->home($this->user('Timothy Lee'))
            ->assertSee('Belum ada request untuk divisimu.')
            ->assertSee('Tidak ada to-do yang belum selesai.')
            ->assertSee('Kamu belum ditugaskan di proker mana pun.')
            ->assertSee('Belum ada agenda yang akan datang.');
    }
}
