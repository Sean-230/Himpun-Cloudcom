<?php

namespace Tests\Feature;

use App\Models\DivisionRequest;
use App\Models\OprecApplicant;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\ProkerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_only_adds_and_is_repeatable(): void
    {
        $this->seed(OrganisationSeeder::class);
        $this->seed(ProkerSeeder::class);

        $active = Term::where('is_active', true)->firstOrFail();
        $old = Term::create(['organisation_id' => $active->organisation_id, 'name' => '2024/2025', 'starts_on' => '2024-08-01', 'ends_on' => '2025-07-31', 'is_active' => false]);
        $before = Proker::where('term_id', $active->id)->pluck('name')->all();
        $kept = Proker::create(['organisation_id' => $active->organisation_id, 'term_id' => $old->id, 'name' => 'Lama', 'type' => 'new']);
        $passwords = User::orderBy('id')->pluck('password', 'id')->all();

        $tables = [
            'users', 'memberships', 'divisions', 'jobdescs', 'interns', 'prokers', 'proker_divisions', 'proker_assignments',
            'proker_division_jobdescs', 'proker_meetings', 'division_requests', 'budget_entries', 'oprec_vacancies',
            'oprec_applicants', 'tasks', 'timeline_items',
        ];
        $counts = fn () => collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();

        $this->seed(DemoSeeder::class);
        $first = $counts();
        $this->seed(DemoSeeder::class);

        $this->assertSame($first, $counts());
        foreach ($first as $table => $count) {
            $this->assertGreaterThan(0, $count, "{$table} is empty");
        }
        // PostgreSQL always enforces foreign keys, so only SQLite needs the explicit check.
        if (DB::getDriverName() === 'sqlite') {
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        }

        $this->assertEqualsCanonicalizing([...$before, 'Hackfest', 'NPLC', 'Red Carpet Night', 'Camjur'], Proker::where('term_id', $active->id)->pluck('name')->all());
        $this->assertModelExists($kept);
        $this->assertSame($passwords, User::whereKey(array_keys($passwords))->orderBy('id')->pluck('password', 'id')->all());
        $this->assertSame(0, User::where('email', 'like', '%@example.test')->where(fn ($q) => $q->whereNotNull('password')->orWhereNotNull('activated_at'))->count());

        foreach (ProkerDivision::whereHas('proker', fn ($q) => $q->whereNotIn('name', [...$before, 'Lama']))->get() as $division) {
            $this->assertTrue($division->assignments()->where('role', ProkerAssignment::ROLE_KOORDINATOR)->exists(), "No koordinator: {$division->name}");
        }
        foreach (Proker::where('term_id', $active->id)->whereNotIn('name', $before)->get() as $proker) {
            $hod = $proker->assignments()->where('role', ProkerAssignment::ROLE_HOD)->sole();
            $this->assertNull($hod->proker_division_id);
            $this->assertSame($proker->assignments()->where('role', ProkerAssignment::ROLE_KETUPEL)->sole()->id, $hod->reports_to_id);
        }
        foreach (DivisionRequest::with(['fromDivision', 'toDivision'])->get() as $request) {
            $this->assertSame($request->proker_id, $request->fromDivision->proker_id);
            $this->assertSame($request->proker_id, $request->toDivision->proker_id);
        }
        foreach (OprecApplicant::with('vacancy.proker')->get() as $applicant) {
            $this->assertFalse($applicant->vacancy->proker->assignments()->whereHas('membership', fn ($q) => $q->where('user_id', $applicant->user_id))->exists());
        }
        $this->assertFalse(ProkerAssignment::whereHas('membership.user', fn ($q) => $q->whereIn('name', ['Clarissa Tan', 'Michelle Wijaya']))->exists());

        $role = fn (string $proker, string $name) => ProkerAssignment::whereHas('proker', fn ($q) => $q->where('name', $proker)->where('term_id', $active->id))
            ->whereHas('membership.user', fn ($q) => $q->where('name', $name))->with('prokerDivision')->firstOrFail();
        foreach ([
            ['NPLC', 'Felicia Hartono', 'koordinator', 'Event'],
            ['NPLC', 'Valerie Susanto', 'koordinator', 'PDD Dokum'],
            ['NPLC', 'Jonathan Kurniawan', 'member', 'PDD Dokum'],
            ['Hackfest', 'Clarissa Putri', 'koordinator', 'PDD Design'],
            ['Hackfest', 'Angeline Chandra', 'ketupel', null],
            ['Hackfest', 'Jessica Lau', 'hod', null],
            ['NPLC', 'Kevin Pratama', 'hod', null],
        ] as [$proker, $name, $expected, $division]) {
            $assignment = $role($proker, $name);
            $this->assertSame([$expected, $division], [$assignment->role, $assignment->prokerDivision?->name], "{$name} in {$proker}");
        }
        $this->assertTrue(DivisionRequest::where('title', 'Foto barang inventaris')->exists());
    }
}
