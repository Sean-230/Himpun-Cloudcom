<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Integrity checks on the seed data files and the proker division catalogue.
 * Plain PHP reads, so no database or framework boot is needed.
 */
class SeedDataTest extends TestCase
{
    /** @return array<string, array<string, string>> division => [name => jabatan] */
    private function roster(): array
    {
        return require __DIR__.'/../../database/seeders/data/members.php';
    }

    private function prokers(): array
    {
        return require __DIR__.'/../../database/seeders/data/prokers.php';
    }

    private function catalogue(): array
    {
        return require __DIR__.'/../../config/proker.php';
    }

    private function names(): array
    {
        return array_merge(...array_map('array_keys', array_values($this->roster())));
    }

    public function test_roster_has_42_unique_members(): void
    {
        $names = $this->names();

        $this->assertCount(42, $names);
        $this->assertSame($names, array_unique($names));
    }

    public function test_each_person_holds_one_role_per_proker(): void
    {
        $names = $this->names();

        foreach ($this->prokers() as $p) {
            $this->assertNotSame($p['ketupel'], $p['pj'], "{$p['nama']}: Ketupel and PJ are one person");

            // One person, one role per proker: Ketupel, PJ, or a single koordinator/anggota slot.
            $everyone = array_filter([$p['ketupel'], $p['pj']]);
            foreach ($p['divisions'] as $d) {
                $everyone = [...$everyone, ...$d['koor'], ...$d['anggota']];
            }

            $this->assertSame($everyone, array_values(array_unique($everyone)), "{$p['nama']}: someone holds more than one role");
            $this->assertSame([], array_diff($everyone, $names), "{$p['nama']}: unknown person");
        }
    }

    public function test_every_seeded_division_exists_in_the_catalogue_with_a_jobdesc(): void
    {
        $catalogue = collect($this->catalogue()['divisions'])->keyBy('name');

        foreach ($this->prokers() as $p) {
            foreach ($p['divisions'] as $d) {
                $this->assertArrayHasKey($d['name'], $catalogue, "{$p['nama']} / {$d['name']}: not in config/proker.php");
                $this->assertNotEmpty($catalogue[$d['name']]['jobdesc'], "{$d['name']}: no jobdesc in catalogue");
            }
        }
    }

    public function test_catalogue_divisions_are_unique_and_every_jobdesc_is_well_formed(): void
    {
        $divisions = $this->catalogue()['divisions'];
        $names = array_column($divisions, 'name');

        $this->assertSame($names, array_unique($names));

        foreach ($divisions as $def) {
            $this->assertNotSame('', trim($def['desc']));

            foreach ($def['jobdesc'] as $j) {
                $this->assertNotSame('', trim($j['title']));
                $this->assertIsInt($j['h']);
            }
        }
    }

    public function test_weekly_meetings_are_well_formed(): void
    {
        $prokers = $this->prokers();

        $this->assertCount(2, $prokers[0]['rapat']);

        foreach ($prokers as $p) {
            foreach ($p['rapat'] as $r) {
                $this->assertContains($r['scope'], ['pleno', 'koor']);
                $this->assertGreaterThanOrEqual(0, $r['day']);
                $this->assertLessThanOrEqual(6, $r['day']);
                $this->assertMatchesRegularExpression('/^\d{2}:\d{2}$/', $r['time']);
            }
        }
    }
}
