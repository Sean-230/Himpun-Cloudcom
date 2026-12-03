<?php

namespace Tests\Feature;

use App\Enums\ProkerStatus;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProkerShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([OrganisationSeeder::class, ProkerSeeder::class]);
    }

    public function test_every_status_renders_for_an_hod(): void
    {
        $proker = Proker::where('name', 'Techfest UC 2026')->firstOrFail();
        $hod = User::where('name', 'Clarissa Tan')->firstOrFail();

        foreach (ProkerStatus::cases() as $status) {
            $proker->update(['status' => $status]);

            $this->actingAs($hod)
                ->withoutVite()
                ->get('/proker/'.$proker->id)
                ->assertOk();
        }
    }

    public function test_every_status_renders_for_an_assigned_member(): void
    {
        $proker = Proker::where('name', 'Techfest UC 2026')->firstOrFail();
        $member = ProkerAssignment::where('proker_id', $proker->id)
            ->where('role', ProkerAssignment::ROLE_MEMBER)
            ->with('membership.user')
            ->firstOrFail()
            ->membership->user;

        foreach (ProkerStatus::cases() as $status) {
            $proker->update(['status' => $status]);

            $this->actingAs($member)
                ->withoutVite()
                ->get('/proker/'.$proker->id)
                ->assertOk();
        }
    }
}
