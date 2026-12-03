<?php

namespace Tests\Feature;

use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MergePjIntoKetupelTest extends TestCase
{
    use RefreshDatabase;

    public function test_pj_becomes_ketupel_only_where_there_is_none(): void
    {
        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
        [$with, $without] = DB::table('proker_assignments')->where('role', 'ketupel')->orderBy('id')->limit(2)->get()->all();

        // Proker 1 has both a Ketupel and a PJ with someone under the PJ; proker 2 has only a PJ.
        $rows = DB::table('proker_assignments')->where('proker_id', $with->proker_id)->where('id', '!=', $with->id)->orderBy('id')->limit(2)->pluck('id');
        DB::table('proker_assignments')->where('id', $rows[0])->update(['role' => 'pj', 'proker_division_id' => null]);
        DB::table('proker_assignments')->where('id', $rows[1])->update(['reports_to_id' => $rows[0]]);
        DB::table('proker_assignments')->where('id', $without->id)->update(['role' => 'pj']);

        (require database_path('migrations/2026_12_01_200300_merge_pj_into_ketupel.php'))->up();

        $this->assertDatabaseMissing('proker_assignments', ['role' => 'pj']);
        $this->assertDatabaseMissing('proker_assignments', ['id' => $rows[0]]);
        $this->assertDatabaseHas('proker_assignments', ['id' => $rows[1], 'reports_to_id' => $with->id]);
        $this->assertDatabaseHas('proker_assignments', ['id' => $without->id, 'role' => 'ketupel']);
    }
}
