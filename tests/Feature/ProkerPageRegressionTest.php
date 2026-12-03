<?php

namespace Tests\Feature;

use App\Models\Proker;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProkerPageRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_give_the_script_what_it_needs_and_count_whole_days(): void
    {
        $this->seed(OrganisationSeeder::class);
        $this->seed(ProkerSeeder::class);
        $hod = User::where('name', 'Michelle Wijaya')->firstOrFail();
        $proker = Proker::where('name', 'Techfest UC 2026')->firstOrFail();
        $proker->update(['starts_on' => today()->addDays(5)]);

        // Without the token every save on the detail page fails in the browser.
        $this->actingAs($hod)->withoutVite()->get('/proker/'.$proker->id)->assertSee('name="csrf-token"', false);
        // A timestamp here would be UTC, one day early in Asia/Jakarta.
        $this->assertSame(today()->addDays(5)->format('Y-m-d'), $proker->fresh()->toArray()['starts_on']);
        $this->actingAs($hod)->withoutVite()->get('/proker')->assertSee('5 hari lagi');
    }
}
