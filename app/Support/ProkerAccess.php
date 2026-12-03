<?php

namespace App\Support;

class ProkerAccess
{
    /** HOD sees everything, a PJ the running prokers they supervise, koordinator and anggota the ones they work in. */
    public static function canSee(array $me, array $proker): bool
    {
        return match ($me['role']) {
            'hod' => true,
            'pj' => $proker['pj'] === $me['name'] && $proker['status'] === 'Berjalan',
            default => in_array(DummyData::roleIn($proker, $me['name']), ['K', 'Ko', 'A'], true),
        };
    }

    /** What the Proker page lists: the running ones for HOD, otherwise everything the person may open. */
    public static function listFor(array $me): array
    {
        $prokers = DummyData::prokers();

        return array_values($me['role'] === 'hod'
            ? array_filter($prokers, fn ($p) => $p['status'] === 'Berjalan')
            : array_filter($prokers, fn ($p) => self::canSee($me, $p)));
    }

    /** What a person does in one proker, in words: "Koordinator Event", "Anggota Tech", "Ketupel". */
    public static function roleLabel(array $proker, string $name): string
    {
        $in = fn (string $list) => implode(', ', array_column(array_filter($proker['divisions'], fn ($d) => in_array($name, $d[$list], true)), 'name'));

        return match (DummyData::roleIn($proker, $name)) {
            'K' => 'Ketupel',
            'PJ' => 'PJ',
            'Ko' => 'Koordinator '.$in('koor'),
            'A' => 'Anggota '.$in('anggota'),
            default => '–',
        };
    }

    /** Divisions of a proker that this person coordinates. */
    public static function divisionsCoordinated(array $proker, string $name): array
    {
        return array_values(array_column(array_filter($proker['divisions'], fn ($d) => in_array($name, $d['koor'], true)), 'name'));
    }
}