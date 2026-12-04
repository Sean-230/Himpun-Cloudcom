<?php

namespace Tests\Feature;

use App\Models\Proker;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealtimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_load_the_realtime_script_once(): void
    {
        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        $this->withoutVite();
        $proker = Proker::where('name', 'Techfest UC 2026')->firstOrFail();
        $hod = User::where('name', 'Clarissa Tan')->firstOrFail();
        $member = User::where('name', 'Timothy Lee')->firstOrFail();
        $dosen = User::factory()->create();
        $proker->organisation->update(['advisor_user_id' => $dosen->id]);
        $count = function (User $user, string $path): string {
            $html = $this->actingAs($user)->get($path)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'realtime.js'), $path);

            return $html;
        };

        foreach (['/dashboard', '/proker', '/anggota', '/divisi', '/internship', '/request-divisi', '/akun', '/todo', '/timeline', '/anggaran', '/oprec', '/berkas'] as $path) {
            $count($hod, $path);
        }
        foreach (['/dashboard', '/proker', '/akun', '/todo'] as $path) {
            $count($member, $path);
        }
        foreach (['/dosen', '/dosen/mahasiswa', '/dosen/mahasiswa/'.$member->id, '/dosen/periode/'.Term::where('is_active', true)->value('id')] as $path) {
            $count($dosen, $path);
        }

        // HOD may have unsaved edits open, so the page asks; a reader's page simply reloads.
        $this->assertStringContainsString('data-realtime-ask', $count($hod, "/proker/{$proker->id}"));
        $this->assertStringNotContainsString('data-realtime-ask', $count($member, "/proker/{$proker->id}"));

        $proker->update(['status' => 'Selesai']);
        $count($member, "/proker/{$proker->id}");

        $this->actingAs($hod)->get('/proker/baru')->assertOk()->assertDontSee('realtime.js');
    }
}
