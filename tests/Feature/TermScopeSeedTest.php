<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\Jobdesc;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TermScopeSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_and_newly_added_divisions_and_jobdescs_belong_to_the_period(): void
    {
        $this->seed(OrganisationSeeder::class);
        $counts = [Division::count(), Jobdesc::count()];

        // Rows left by the old seeder had no period; running it again adopts them.
        Division::query()->update(['term_id' => null]);
        Jobdesc::query()->update(['term_id' => null]);
        $this->seed(OrganisationSeeder::class);

        $this->assertSame($counts, [Division::count(), Jobdesc::count()]);
        $this->assertSame(0, Division::whereNull('term_id')->count() + Jobdesc::whereNull('term_id')->count());

        $this->actingAs(User::where('name', 'Michelle Wijaya')->firstOrFail());
        $this->post('/divisi', ['name' => 'Baru'])->assertSessionHasNoErrors();
        $this->post('/jobdesc', ['division_id' => null, 'title' => 'Slot baru', 'level' => 'hod'])->assertSessionHasNoErrors();
        $this->assertSame(0, Division::whereNull('term_id')->count() + Jobdesc::whereNull('term_id')->count());
    }

    public function test_reseeding_leaves_passwords_resets_and_removed_students_alone(): void
    {
        $this->seed(OrganisationSeeder::class);
        [$changed, $reset, $removed] = User::orderBy('id')->take(3)->get()->all();
        $changed->update(['password' => 'rahasia-baru']);
        $reset->forceFill(['password' => null])->save();
        $removed->delete();
        $total = User::withTrashed()->count();

        $this->seed(OrganisationSeeder::class);

        $this->assertTrue(Hash::check('rahasia-baru', $changed->fresh()->password));
        $this->assertNull($reset->fresh()->password);
        $this->assertTrue(User::withTrashed()->findOrFail($removed->id)->trashed());
        $this->assertSame($total, User::withTrashed()->count());
    }
}
