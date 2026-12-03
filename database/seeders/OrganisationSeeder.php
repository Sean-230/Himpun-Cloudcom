<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OrganisationSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organisation::firstOrCreate(
            ['slug' => 'su-imt'],
            [
                'name' => 'SU IMT',
                'type' => 'himpunan',
                'faculty' => 'School of Information Technology',
            ]
        );

        $term = Term::firstOrCreate(
            ['organisation_id' => $org->id, 'name' => '2025/2026'],
            [
                'starts_on' => '2025-08-01',
                'ends_on' => '2026-07-31',
                'is_active' => true,
            ]
        );

        $standingDivisions = [
            'Tech',
            'PDD Design',
            'PDD Dokum',
            'Event',
            'Social Relation',
            'Properties',
        ];

        $divisions = [];
        foreach ($standingDivisions as $divName) {
            // Adopts a row seeded earlier without a period instead of creating a twin.
            $division = Division::where(['organisation_id' => $org->id, 'name' => $divName])
                ->where(fn ($q) => $q->where('term_id', $term->id)->orWhereNull('term_id'))
                ->first() ?? new Division(['organisation_id' => $org->id, 'name' => $divName]);
            $division->fill(['term_id' => $term->id])->save();
            $divisions[$divName] = $division;
        }

        $defaultPassword = Hash::make('password');

        // data/members.php: division => [name => jabatan]. NIMs are numbered in roster order.
        $nimNumber = 0;
        foreach (require __DIR__.'/data/members.php' as $divisionName => $people) {
            foreach ($people as $name => $jabatan) {
                $isHod = $divisionName === 'HOD';
                $member = [
                    'name' => $name,
                    'nim' => sprintf('0706012310%03d', ++$nimNumber),
                    'divisi' => $divisionName,
                    'jabatan' => $jabatan,
                ];
                $division = $isHod ? null : ($divisions[$divisionName] ?? null);

                $level = match (true) {
                    $isHod => 'hod',
                    $member['jabatan'] === 'Koordinator' => 'koordinator',
                    default => 'staff',
                };

                $keys = [
                    'organisation_id' => $org->id,
                    'division_id' => $division?->id,
                    'title' => $member['jabatan'],
                    'level' => $level,
                ];
                $jobdesc = Jobdesc::where($keys)
                    ->where(fn ($q) => $q->where('term_id', $term->id)->orWhereNull('term_id'))
                    ->first() ?? new Jobdesc($keys + [
                        'description' => $isHod
                            ? "Executive Board — {$member['jabatan']}"
                            : "{$member['jabatan']} Divisi {$member['divisi']}",
                    ]);
                $jobdesc->fill(['term_id' => $term->id])->save();

                $emailSlug = Str::slug($member['name'], '.');

                $user = User::withTrashed()->firstOrNew(['nim' => $member['nim']]);
                if ($user->trashed()) {
                    continue; // removed by the Dosen Pembina: leave them removed
                }
                // Only a new account gets the default password; a rerun must not undo a change or a reset.
                if (! $user->exists) {
                    $user->password = $defaultPassword;
                }
                $user->fill([
                    'name' => $member['name'],
                    'email' => "{$emailSlug}@student.ciputra.ac.id",
                ])->save();

                Membership::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'organisation_id' => $org->id,
                        'term_id' => $term->id,
                    ],
                    [
                        'division_id' => $division?->id,
                        'jobdesc_id' => $jobdesc->id,
                        'status' => 'active',
                    ]
                );
            }
        }
    }
}
