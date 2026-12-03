<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginAndSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_throttled_after_five_attempts_per_minute(): void
    {
        $this->seed(OrganisationSeeder::class);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'nobody@student.ciputra.ac.id', 'password' => 'wrong'])
                ->assertStatus(302);
        }

        $this->post('/login', ['email' => 'nobody@student.ciputra.ac.id', 'password' => 'wrong'])
            ->assertStatus(429);
    }

    public function test_member_search_is_case_insensitive(): void
    {
        $this->seed(OrganisationSeeder::class);
        $hod = User::where('name', 'Michelle Wijaya')->firstOrFail();
        $this->actingAs($hod);

        foreach (['MICHELLE', 'michelle'] as $q) {
            $this->withoutVite()->get('/anggota?q='.$q)
                ->assertOk()
                ->assertSee('Michelle Wijaya')
                ->assertDontSee('Clarissa Tan');
        }
    }
}
