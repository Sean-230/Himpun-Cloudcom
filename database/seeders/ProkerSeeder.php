<?php

namespace Database\Seeders;

use App\Enums\ProkerStatus;
use App\Models\Division;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\ProkerDivisionJobdesc;
use App\Models\ProkerMeeting;
use App\Models\Term;
use App\Support\DummyData;
use Illuminate\Database\Seeder;

/**
 * Seeds the baseline prokers from DummyData. Every write is an updateOrCreate on the
 * natural key, so running it again only refreshes rows. Requires OrganisationSeeder first.
 */
class ProkerSeeder extends Seeder
{
    private const RANK = [
        ProkerAssignment::ROLE_KETUPEL => 4,
        ProkerAssignment::ROLE_PJ => 3,
        ProkerAssignment::ROLE_KOORDINATOR => 2,
        ProkerAssignment::ROLE_MEMBER => 1,
    ];

    /**
     * RequestSeeder gives these two people a different Techfest division (Marketing, and
     * 'PDD Desain'). Their dummy Techfest rows would collide with it on the one-role-per-proker
     * unique index, so they are not seeded here. Remove this once the dummy data is reconciled.
     */
    private const REQUEST_SEEDER_OVERRIDES = [
        'Techfest UC 2026' => ['Clarissa Putri', 'Bella Wirawan'],
    ];

    public function run(): void
    {
        $org = Organisation::where('slug', 'su-imt')->first();
        $term = $org ? Term::where('organisation_id', $org->id)->where('is_active', true)->first() : null;
        if (! $org || ! $term) {
            $this->command?->warn('ProkerSeeder skipped: run OrganisationSeeder first.');

            return;
        }

        $memberships = Membership::where('organisation_id', $org->id)
            ->where('term_id', $term->id)
            ->with('user:id,name')
            ->get()
            ->filter(fn ($m) => $m->user)
            ->keyBy(fn ($m) => $m->user->name);

        $standing = Division::where('organisation_id', $org->id)->pluck('id', 'name');

        foreach (DummyData::prokers() as $p) {
            $proker = Proker::updateOrCreate(
                ['organisation_id' => $org->id, 'term_id' => $term->id, 'name' => $p['nama']],
                [
                    'type' => $p['jenis'] === 'Baru' ? 'new' : 'repeat',
                    'status' => ProkerStatus::from($p['status']),
                    // Hari-H lives in starts_on (ProkerWriteController); ends_on is cleared so old seeded rows are corrected.
                    'starts_on' => $p['hariH'],
                    'ends_on' => null,
                    'location' => $p['lokasi'],
                ],
            );

            $divisions = [];
            foreach ($p['divisions'] as $d) {
                $divisions[$d['name']] = ProkerDivision::updateOrCreate(
                    ['proker_id' => $proker->id, 'name' => $d['name']],
                    ['division_id' => $standing[$d['name']] ?? null],
                );

                foreach ($d['jobdesc'] as $j) {
                    ProkerDivisionJobdesc::updateOrCreate(
                        ['proker_division_id' => $divisions[$d['name']]->id, 'title' => $j['title']],
                        ['days_before' => $j['h'], 'done' => $j['done']],
                    );
                }
            }

            // Collect every role, then keep the highest per person (ketupel > pj > koordinator > member).
            $candidates = [];
            if ($p['ketupel']) {
                $candidates[] = [$p['ketupel'], ProkerAssignment::ROLE_KETUPEL, null];
            }
            if ($p['pj']) {
                $candidates[] = [$p['pj'], ProkerAssignment::ROLE_PJ, null];
            }
            foreach ($p['divisions'] as $d) {
                foreach ($d['koor'] as $name) {
                    $candidates[] = [$name, ProkerAssignment::ROLE_KOORDINATOR, $d['name']];
                }
                foreach ($d['anggota'] as $name) {
                    $candidates[] = [$name, ProkerAssignment::ROLE_MEMBER, $d['name']];
                }
            }

            $best = [];
            foreach ($candidates as [$name, $role, $division]) {
                if (! isset($best[$name]) || self::RANK[$role] > self::RANK[$best[$name][0]]) {
                    $best[$name] = [$role, $division];
                }
            }

            $skip = self::REQUEST_SEEDER_OVERRIDES[$p['nama']] ?? [];
            foreach ($best as $name => [$role, $division]) {
                $membership = $memberships[$name] ?? null;
                if (! $membership) {
                    $this->command?->warn("No active membership for {$name}; skipped in {$p['nama']}.");

                    continue;
                }
                if (in_array($name, $skip, true)) {
                    continue;
                }

                ProkerAssignment::updateOrCreate(
                    ['proker_id' => $proker->id, 'membership_id' => $membership->id],
                    ['proker_division_id' => $division ? $divisions[$division]->id : null, 'role' => $role],
                );
            }

            foreach ($p['rapat'] as $r) {
                ProkerMeeting::updateOrCreate(
                    ['proker_id' => $proker->id, 'scope' => $r['scope'], 'weekday' => $r['day'], 'starts_at' => $r['time']],
                    ['place' => $r['place']],
                );
            }
        }
    }
}
