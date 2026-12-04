<?php

namespace Database\Seeders;

use App\Enums\ProkerStatus;
use App\Models\BudgetEntry;
use App\Models\Division;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\ProkerDivisionJobdesc;
use App\Models\Task;
use App\Models\Term;
use App\Models\TimelineItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Example data: a finished 2024/2025 period for the Berkas page. Only adds; a proker that already exists is left alone. */
class DemoArchiveSeeder extends Seeder
{
    /** name => [date, location, description, planned, actual, income, jobdescs left open, [ketupel, ...committee]] */
    private const PROKERS = [
        'Hackfest' => ['2025-01-18', 'Auditorium Universitas Ciputra', 'Hackathon 24 jam bertema layanan kampus, diikuti 32 tim.', 18500000, 17240000, 19500000, 0, ['Kevin Pratama', 'Rafael Santoso', 'Andreas Gunawan', 'Clarissa Putri', 'Bella Wirawan', 'Samuel Budiman', 'Grace Tanuwijaya', 'Nathan Setiadi', 'Timothy Lee']],
        'NPLC' => ['2025-02-15', 'Gedung UC Lantai 7', 'Kompetisi logika pemrograman SMA/SMK dengan 64 tim dari 21 sekolah.', 15000000, 16350000, 17000000, 1, ['Felicia Hartono', 'Jessica Lau', 'Evelyn Kusnadi', 'Vincent Oey', 'Valerie Susanto', 'Kenneth Alamsyah', 'Priscilla Halim', 'Jonathan Kurniawan', 'Gabriel Tan']],
        'Camjur' => ['2025-05-10', 'Villa Trawas, Mojokerto', 'Camp jurusan dua hari satu malam untuk 120 mahasiswa baru.', 24000000, 22880000, 24500000, 0, ['Stella Rahardja', 'Olivia Gunadi', 'Stefanus Wijaya', 'Melissa Darmawan', 'Cindy Hermawan', 'Aldo Wongso', 'Sherly Antonius', 'Reynaldo Tjandra', 'Marcus Halim']],
        'Company Visit' => ['2024-10-24', 'Tiga perusahaan teknologi, Jakarta', 'Kunjungan industri tiga hari bersama 45 mahasiswa.', 31000000, 30150000, 31500000, 0, ['Angeline Chandra', 'Natasha Gozali', 'Hans Pangestu', 'Joshua Lukito', 'Nathan Setiadi', 'Michael Sutanto', 'Vincent Oey', 'Bella Wirawan', 'Christian Salim']],
        'Malam Keakraban' => ['2024-09-14', 'Amphitheater UC', 'Malam perkenalan pengurus dan mahasiswa baru.', 7500000, 6920000, 7000000, 2, ['Bryan Santoso', 'Samuel Budiman', 'Timothy Lee', 'Grace Tanuwijaya', 'Jonathan Kurniawan', 'Olivia Gunadi', 'Clarissa Putri', 'Cindy Hermawan', 'Andreas Gunawan']],
        'Workshop UI/UX' => ['2025-03-22', 'Lab Komputer UC', 'Workshop desain antarmuka satu hari untuk 60 peserta.', 4200000, 3875000, 4500000, 0, ['Clarissa Putri', 'Kenneth Alamsyah', 'Gabriel Tan', 'Priscilla Halim', 'Valerie Susanto', 'Jessica Lau', 'Joshua Lukito', 'Reynaldo Tjandra', 'Hans Pangestu']],
    ];

    /** The committee list above, after the Ketupel, fills these in turn: four koordinators, then members. */
    private const DIVISIONS = ['Event', 'Tech', 'PDD Design', 'PDD Dokum'];

    /** [kind, type, division, category, share of the column in percent] */
    private const BUDGET = [
        ['planned', 'expense', 'Event', 'Konsumsi dan venue', 60],
        ['planned', 'expense', 'PDD Design', 'Publikasi', 25],
        ['planned', 'expense', 'Tech', 'Sistem dan perlengkapan', 15],
        ['actual', 'expense', 'Event', 'Konsumsi dan venue', 60],
        ['actual', 'expense', 'PDD Design', 'Publikasi', 25],
        ['actual', 'expense', 'Tech', 'Sistem dan perlengkapan', 15],
        ['actual', 'income', 'Event', 'Sponsor dan tiket', 100],
    ];

    private const TASKS = ['Event' => 'Susun rundown final', 'Tech' => 'Siapkan form pendaftaran', 'PDD Design' => 'Rilis poster dan feeds', 'PDD Dokum' => 'Serahkan aftermovie'];

    public function run(): void
    {
        $org = Organisation::where('slug', 'su-imt')->first();
        $active = $org ? Term::where('organisation_id', $org->id)->where('is_active', true)->first() : null;

        if (! $active) {
            $this->command?->warn('DemoArchiveSeeder skipped: SU IMT has no active period.');

            return;
        }

        DB::transaction(function () use ($org, $active) {
            $term = Term::firstOrCreate(
                ['organisation_id' => $org->id, 'name' => '2024/2025'],
                ['starts_on' => '2024-08-01', 'ends_on' => '2025-07-31', 'is_active' => false],
            );
            $scope = ['organisation_id' => $org->id, 'term_id' => $term->id];
            $users = Membership::where(['organisation_id' => $org->id, 'term_id' => $active->id, 'status' => 'active'])
                ->with('user')->get()->pluck('user')->filter()->keyBy('name');
            $standing = collect(self::DIVISIONS)->mapWithKeys(fn ($d) => [$d => Division::firstOrCreate($scope + ['name' => $d])->id]);

            foreach (self::PROKERS as $name => $data) {
                if (Proker::where('term_id', $term->id)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
                    continue;
                }

                $this->seedProker($scope, $name, $data, $users, $standing);
            }
        });
    }

    private function seedProker(array $scope, string $name, array $data, $users, $standing): void
    {
        [$date, $location, $description, $planned, $actual, $income, $open, $people] = $data;
        $proker = Proker::create($scope + [
            'name' => $name, 'type' => 'new', 'status' => ProkerStatus::Selesai,
            'description' => $description, 'starts_on' => $date, 'location' => $location,
            // The limit is the plan, so only NPLC (16.350.000 spent) is over.
            'budget_limit' => $planned,
        ]);

        // Alumni memberships: they record the past period and give nobody access today.
        $assign = function (?string $person, string $role, ?int $division, ?int $reportsTo) use ($scope, $proker, $users, $standing) {
            if (! isset($users[$person])) {
                return null;
            }
            $membership = Membership::firstOrCreate($scope + ['user_id' => $users[$person]->id], ['division_id' => $standing['Event'], 'status' => 'alumni']);

            return ProkerAssignment::create(['proker_id' => $proker->id, 'membership_id' => $membership->id, 'proker_division_id' => $division, 'role' => $role, 'reports_to_id' => $reportsTo]);
        };

        $ketupel = $assign(array_shift($people), ProkerAssignment::ROLE_KETUPEL, null, null);
        $catalogue = collect(config('proker.divisions'))->keyBy('name');
        $divisions = [];

        foreach (self::DIVISIONS as $i => $divisionName) {
            $division = $divisions[$divisionName] = ProkerDivision::create(['proker_id' => $proker->id, 'division_id' => $standing[$divisionName], 'name' => $divisionName]);
            $koor = $assign($people[$i] ?? null, ProkerAssignment::ROLE_KOORDINATOR, $division->id, $ketupel?->id);
            $assign($people[$i + 4] ?? null, ProkerAssignment::ROLE_MEMBER, $division->id, $koor?->id);

            foreach ($catalogue[$divisionName]['jobdesc'] ?? [] as $n => $job) {
                // The unfinished ones sit in Event, so a period shows something to learn from.
                $left = $divisionName === 'Event' && $n < $open;
                ProkerDivisionJobdesc::create(['proker_division_id' => $division->id, 'title' => $job['title'], 'days_before' => $job['h'], 'done' => ! $left]);
            }

            Task::create([
                'proker_id' => $proker->id, 'proker_division_id' => $division->id, 'created_by' => $koor?->id, 'title' => self::TASKS[$divisionName],
                'due_on' => date('Y-m-d', strtotime("{$date} -14 days")), 'status' => $divisionName === 'Event' && $open ? 'doing' : 'done',
            ]);
        }

        $proker->relinkReports();

        foreach (self::BUDGET as [$kind, $type, $divisionName, $category, $percent]) {
            $total = $kind === 'planned' ? $planned : ($type === 'income' ? $income : $actual);
            BudgetEntry::create([
                'proker_id' => $proker->id, 'proker_division_id' => $divisions[$divisionName]->id, 'kind' => $kind, 'type' => $type,
                'category' => $category, 'amount' => intdiv($total * $percent, 100), 'entry_date' => $date, 'status' => 'approved',
            ]);
        }

        TimelineItem::create(['proker_id' => $proker->id, 'title' => 'Hari-H '.$name, 'starts_on' => $date, 'ends_on' => null, 'detail' => $description]);
    }
}
