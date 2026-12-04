<?php

namespace Database\Seeders;

use App\Models\DivisionRequest;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Seeder;

class RequestSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organisation::where('slug', 'su-imt')->first();
        if (! $org) {
            return;
        }

        $term = Term::where('organisation_id', $org->id)->where('is_active', true)->first();
        if (! $term) {
            return;
        }

        // Create a real Proker for testing
        $proker = Proker::updateOrCreate(
            ['name' => 'Techfest UC 2026', 'organisation_id' => $org->id, 'term_id' => $term->id],
            [
                'type' => 'new',
                'status' => 'Berjalan',
                'starts_on' => now(),
                'ends_on' => now()->addMonth(),
            ]
        );

        // List of all required divisions
        $divisionNames = [
            'Tech',
            'Event',
            'Inventory',
            'People Relation',
            'Marketing',
            'PDD Dokum',
            'PDD Design',
        ];

        $prokerDivisions = [];
        foreach ($divisionNames as $name) {
            $prokerDivisions[$name] = ProkerDivision::updateOrCreate(
                ['proker_id' => $proker->id, 'name' => $name]
            );
        }

        // Map users to divisions
        $mapping = [
            'Andreas Gunawan' => 'Tech',
            'Felicia Hartono' => 'Event',
            'Vincent Oey' => 'Inventory',
            'Evelyn Kusnadi' => 'People Relation',
            'Clarissa Putri' => 'Marketing',
            'Valerie Susanto' => 'PDD Dokum',
            'Bella Wirawan' => 'PDD Design',
        ];

        foreach ($mapping as $userName => $divName) {
            $user = User::where('name', $userName)->first();
            if ($user) {
                ProkerAssignment::updateOrCreate(
                    [
                        'proker_id' => $proker->id,
                        'membership_id' => $user->memberships()->first()->id,
                        'proker_division_id' => $prokerDivisions[$divName]->id,
                    ],
                    ['role' => ProkerAssignment::ROLE_KOORDINATOR]
                );
            }
        }

        // Create initial dummy request
        // firstOrCreate: a rerun must not add a second copy.
        DivisionRequest::firstOrCreate(['proker_id' => $proker->id, 'title' => 'Request Landing Page'], [
            'from_proker_division_id' => $prokerDivisions['Event']->id,
            'to_proker_division_id' => $prokerDivisions['Tech']->id,
            'from_user_id' => User::where('name', 'Felicia Hartono')->first()->id,
            'to_user_id' => User::where('name', 'Andreas Gunawan')->first()->id,
            'note' => 'Butuh landing page untuk registrasi peserta.',
            'due_on' => now()->addWeeks(2),
            'status' => DivisionRequest::STATUS_MENUNGGU,
        ]);
    }
}
