<?php

namespace Database\Seeders;

use App\Enums\ProkerStatus;
use App\Models\BudgetEntry;
use App\Models\Division;
use App\Models\DivisionRequest;
use App\Models\Intern;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\OprecApplicant;
use App\Models\OprecVacancy;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\ProkerDivisionJobdesc;
use App\Models\ProkerMeeting;
use App\Models\Task;
use App\Models\Term;
use App\Models\TimelineItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Presentation data. DESTRUCTIVE: deletes every proker of SU IMT's active period (with everything
 * hanging off it) and writes four demo prokers. Members, passwords and other periods are not touched.
 * Run on purpose only: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    /** Each division lists [koordinator, ...members]; an absent name is skipped and the next one leads. */
    private const PROKERS = [
        'Hackfest' => [
            'status' => ProkerStatus::Berjalan, 'type' => 'repeat', 'date' => '2027-01-23', 'location' => 'Auditorium Universitas Ciputra',
            'description' => 'Hackathon 24 jam untuk mahasiswa se-Jawa Timur dengan tema solusi digital bagi UMKM lokal.',
            'ketupel' => 'Angeline Chandra', 'hod' => 'Jessica Lau', 'jobdescDone' => 2,
            'divisions' => [
                'Event' => ['Rafael Santoso', 'Samuel Budiman', 'Natasha Gozali'],
                'PDD Dokum' => ['Bella Wirawan', 'Nathan Setiadi', 'Cindy Hermawan'],
                'PDD Design' => ['Clarissa Putri', 'Grace Tanuwijaya', 'Sherly Antonius'],
                'Tech' => ['Andreas Gunawan', 'Stefanus Wijaya', 'Timothy Lee', 'Christian Salim'],
            ],
            'timeline' => [
                ['Open registration', '2026-12-07', '2026-12-28', 'Pendaftaran tim (3-4 orang) lewat landing page.'],
                ['Technical meeting', '2027-01-09', null, 'Penjelasan aturan, studi kasus, dan kriteria penilaian lewat Zoom.'],
                ['Gladi bersih', '2027-01-21', null, 'Uji coba jaringan, listrik, dan alur check-in di auditorium.'],
                ['Hari-H Hackfest', '2027-01-23', '2027-01-24', 'Hacking 24 jam, mentoring, presentasi final, dan awarding.'],
            ],
            'requests' => [
                ['Event', 'Tech', 'Form registrasi tim peserta', 'Butuh unggah KTM dan validasi jumlah anggota.', '2026-12-08', 'Diproses'],
                ['Tech', 'PDD Design', 'Aset visual landing page', 'Hero banner, logo sponsor, dan ikon timeline.', '2026-12-10', 'Menunggu'],
                ['PDD Design', 'PDD Dokum', 'Foto Hackfest tahun lalu', 'Untuk bahan feeds teaser.', '2026-12-02', 'Selesai'],
            ],
        ],
        'NPLC' => [
            'status' => ProkerStatus::Berjalan, 'type' => 'repeat', 'date' => '2027-02-20', 'location' => 'Gedung UC Lantai 7',
            'description' => 'Kompetisi pemrograman dan logika tingkat nasional untuk siswa SMA/SMK, babak penyisihan online dan final onsite.',
            'ketupel' => 'Rafael Santoso', 'hod' => 'Kevin Pratama', 'jobdescDone' => 2,
            'divisions' => [
                'Event' => ['Felicia Hartono', 'Jessica Lau', 'Kenneth Alamsyah'],
                'PDD Dokum' => ['Valerie Susanto', 'Jonathan Kurniawan', 'Reynaldo Tjandra'],
                'PDD Design' => ['Vincent Oey', 'Priscilla Halim', 'Joshua Lukito'],
                'Tech' => ['Evelyn Kusnadi', 'Gabriel Tan', 'Hans Pangestu'],
            ],
            'timeline' => [
                ['Sosialisasi ke sekolah', '2026-11-30', '2026-12-18', 'Roadshow dan pengiriman undangan ke SMA/SMK mitra.'],
                ['Pendaftaran peserta', '2026-12-14', '2027-01-29', 'Gelombang early bird sampai 31 Desember.'],
                ['Babak penyisihan online', '2027-02-06', null, 'Soal logika dan pemrograman dasar di online judge.'],
                ['Pengumuman finalis', '2027-02-10', null, '20 tim terbaik diundang ke babak final.'],
                ['Final onsite', '2027-02-20', null, 'Live coding, presentasi, dan awarding di kampus.'],
            ],
            'requests' => [
                ['Event', 'PDD Dokum', 'Foto barang inventaris', 'Foto semua barang inventaris untuk daftar peminjaman.', '2026-12-11', 'Menunggu'],
                ['Event', 'Tech', 'Online judge babak penyisihan', 'Siapkan akun peserta dan bank soal.', '2027-01-15', 'Diproses'],
                ['PDD Dokum', 'PDD Design', 'Template overlay aftermovie', 'Lower third dan bumper pembuka.', '2027-01-08', 'Ditolak'],
            ],
        ],
        'Red Carpet Night' => [
            'status' => ProkerStatus::PembentukanPanitia, 'type' => 'new', 'date' => '2027-04-10', 'location' => 'Ballroom Ciputra World Surabaya',
            'description' => 'Malam apresiasi pengurus dan anggota SU IMT dengan konsep red carpet, awarding, dan penampilan talent.',
            'ketupel' => 'Stella Rahardja', 'hod' => 'Kenneth Alamsyah', 'jobdescDone' => 1,
            'divisions' => [
                'Event' => ['Natasha Gozali', 'Olivia Gunadi', 'Samuel Budiman'],
                'PDD Dokum' => ['Nathan Setiadi', 'Bella Wirawan'],
                'PDD Design' => ['Grace Tanuwijaya', 'Sherly Antonius', 'Vincent Oey'],
                'Tech' => ['Timothy Lee', 'Christian Salim'],
            ],
            'timeline' => [
                ['Penetapan konsep dan dresscode', '2027-01-11', '2027-01-22', 'Moodboard, tema, dan kategori award.'],
                ['Survei dan booking venue', '2027-01-25', '2027-02-12', 'Bandingkan tiga venue beserta paket konsumsinya.'],
                ['Penjualan tiket', '2027-03-01', '2027-03-26', 'Tiket anggota dan tamu alumni.'],
                ['Malam Red Carpet', '2027-04-10', null, 'Red carpet, dinner, awarding, dan penampilan.'],
            ],
            'requests' => [
                ['Event', 'PDD Design', 'Desain undangan digital', 'Tema hitam-emas, sertakan RSVP.', '2027-02-19', 'Menunggu'],
                ['Event', 'Tech', 'Sistem voting nominasi', 'Satu akun satu suara.', '2027-02-26', 'Menunggu'],
            ],
        ],
        'Camjur' => [
            'status' => ProkerStatus::Usulan, 'type' => 'repeat', 'date' => '2027-05-15', 'location' => 'Villa Trawas, Mojokerto',
            'description' => 'Camp jurusan dua hari satu malam untuk mengakrabkan mahasiswa baru dengan pengurus dan dosen.',
            'ketupel' => 'Bryan Santoso', 'hod' => 'Olivia Gunadi', 'jobdescDone' => 0,
            'divisions' => [
                'Event' => ['Jessica Lau', 'Michael Sutanto', 'Aldo Wongso'],
                'PDD Dokum' => ['Cindy Hermawan', 'Jonathan Kurniawan'],
                'PDD Design' => ['Priscilla Halim', 'Melissa Darmawan'],
                'Tech' => ['Stefanus Wijaya', 'Marcus Halim'],
            ],
            'timeline' => [
                ['Penyusunan proposal', '2027-02-01', '2027-02-19', 'Konsep, rundown kasar, dan RAB.'],
                ['Survei lokasi', '2027-03-06', null, 'Cek kapasitas villa, akses bus, dan titik evakuasi.'],
                ['Pendaftaran peserta', '2027-04-05', '2027-04-23', 'Termasuk surat izin orang tua dan data kesehatan.'],
                ['Camp jurusan', '2027-05-15', '2027-05-16', 'Games, sharing session, dan malam keakraban.'],
            ],
            'requests' => [
                ['Event', 'Tech', 'Formulir data kesehatan peserta', 'Alergi, obat rutin, dan kontak darurat.', '2027-03-19', 'Menunggu'],
            ],
        ],
    ];

    /** [title, description, days from 2026-12-04, status, from HOD] */
    private const TASKS = [
        'Event' => [
            ['Susun draft rundown', 'Per sesi, lengkap dengan PIC.', -3, 'done', false],
            ['Hubungi pembicara dan juri', 'Kirim ToR dan konfirmasi jadwal.', 6, 'doing', false],
            ['Daftar kebutuhan perlengkapan', 'Pisahkan pinjam kampus dan sewa.', 12, 'todo', false],
            ['Serahkan rundown final ke HOD', null, 18, 'todo', true],
        ],
        'PDD Dokum' => [
            ['Buat shotlist liputan', null, -1, 'done', false],
            ['Cek kamera dan baterai', 'Termasuk kartu memori cadangan.', 9, 'todo', false],
            ['Rapikan arsip dokumentasi di Drive', 'Satu folder per kegiatan.', 5, 'doing', true],
        ],
        'PDD Design' => [
            ['Moodboard dan key visual', null, -2, 'done', false],
            ['Feeds teaser Instagram', 'Tiga slide, rasio 4:5.', 4, 'doing', false],
            ['Poster pendaftaran', null, 8, 'todo', false],
            ['Cek penggunaan logo kampus', 'Ikuti panduan brand.', 10, 'todo', true],
        ],
        'Tech' => [
            ['Siapkan repository dan hosting', null, -4, 'done', false],
            ['Halaman registrasi', 'Validasi email dan NIM.', 7, 'doing', false],
            ['QR check-in', null, 20, 'todo', false],
            ['Backup data peserta mingguan', null, 14, 'todo', true],
        ],
    ];

    /** [kind, type, division, category, description, amount, date, status] */
    private const BUDGET = [
        ['planned', 'expense', 'Event', 'Konsumsi', 'Konsumsi peserta dan panitia', 6500000, '2026-11-27', 'approved'],
        ['planned', 'expense', 'Event', 'Venue', 'Sewa tempat dan sound system', 8000000, '2026-11-27', 'approved'],
        ['planned', 'expense', 'PDD Design', 'Publikasi', 'Cetak backdrop, banner, dan name tag', 1750000, '2026-11-28', 'approved'],
        ['planned', 'expense', 'PDD Dokum', 'Dokumentasi', 'Sewa lensa dan lighting', 900000, '2026-11-28', 'approved'],
        ['planned', 'income', 'Event', 'Sponsor', 'Target sponsor dan tiket', 12000000, '2026-11-28', 'approved'],
        ['planned', 'expense', 'Tech', 'Sistem', 'Domain dan hosting', 450000, '2026-12-01', 'pending'],
        ['planned', 'expense', 'PDD Design', 'Merchandise', 'Kaos panitia premium', 3200000, '2026-12-01', 'rejected'],
    ];

    /** Only prokers already running have money moving. */
    private const REALISATION = [
        ['actual', 'income', 'Event', 'Sponsor', 'Termin pertama sponsor utama', 5000000, '2026-12-01', 'approved'],
        ['actual', 'expense', 'Event', 'Venue', 'DP sewa tempat', 2500000, '2026-12-02', 'approved'],
        ['actual', 'expense', 'Tech', 'Sistem', 'Pembayaran domain', 185000, '2026-12-03', 'approved'],
        ['actual', 'expense', 'PDD Design', 'Publikasi', 'Cetak poster A3', 275000, '2026-12-03', 'pending'],
    ];

    /** [division, title, quota, requirements, status, closes_at, [[applicant, status, notes]]] */
    private const VACANCIES = [
        'Hackfest' => [
            ['Event', 'Liaison Officer peserta', 3, 'Komunikatif dan siap jaga shift malam.', 'open', '2027-01-08', [
                ['Olivia Gunadi', 'interview', 'Pernah jadi LO di acara fakultas.'],
                ['Michael Sutanto', 'screening', 'Ingin belajar mengurus peserta.'],
                ['Aldo Wongso', 'applied', 'Siap shift malam.'],
            ]],
            ['Tech', 'Staff jaringan dan check-in', 2, 'Paham dasar jaringan.', 'open', '2027-01-04', [
                ['Marcus Halim', 'applied', 'Biasa pasang router dan access point.'],
                ['Ricky Tanoto', 'rejected', 'Jadwal bentrok di hari-H.'],
            ]],
        ],
        'NPLC' => [
            ['PDD Dokum', 'Videografer final', 2, 'Bisa editing dasar, punya portofolio.', 'open', '2027-01-15', [
                ['Livia Santosa', 'applied', 'Portofolio aftermovie angkatan.'],
                ['Shania Widjaja', 'screening', null],
            ]],
            ['Event', 'Pengawas babak penyisihan', 4, 'Teliti dan standby penuh di hari lomba.', 'closed', '2026-12-01', [
                ['Daniel Kurnia', 'rejected', null],
                ['Melissa Darmawan', 'interview', 'Pernah mengawas try out.'],
            ]],
        ],
        'Red Carpet Night' => [
            ['Event', 'Tim talent dan MC', 3, 'Percaya diri tampil di depan umum.', 'open', '2027-02-05', [
                ['Michael Sutanto', 'applied', 'Biasa MC acara kampus.'],
                ['Shania Widjaja', 'applied', null],
            ]],
        ],
        'Camjur' => [
            ['Event', 'Tim games dan outbound', 4, 'Energik dan bisa memimpin permainan.', 'draft', null, []],
        ],
    ];

    /** [name, email, standing division, score]. Obviously fake accounts. */
    private const INTERNS = [
        ['Intern Demo Alya', 'intern.alya@example.test', 'Tech', 82],
        ['Intern Demo Bima', 'intern.bima@example.test', 'PDD Design', 76],
        ['Intern Demo Citra', 'intern.citra@example.test', 'Event', null],
    ];

    public function run(): void
    {
        $org = Organisation::where('slug', 'su-imt')->first();
        $term = $org ? Term::where('organisation_id', $org->id)->where('is_active', true)->first() : null;
        if (! $term) {
            $this->command?->warn('DemoSeeder skipped: SU IMT has no active period.');

            return;
        }

        DB::transaction(function () use ($org, $term) {
            $this->deleteProkers($org, $term);

            $members = Membership::where(['organisation_id' => $org->id, 'term_id' => $term->id, 'status' => 'active'])
                ->with(['user', 'jobdesc'])->get()
                ->filter(fn ($m) => $m->user && ! $m->user->trashed())
                ->keyBy(fn ($m) => $m->user->name);
            $hod = $members->first(fn ($m) => $m->jobdesc?->level === 'hod')?->user_id;

            foreach (self::PROKERS as $name => $data) {
                $this->seedProker($org, $term, $name, $data, $members, $hod);
            }

            $this->seedInterns($org, $term);
        });
    }

    private function deleteProkers(Organisation $org, Term $term): void
    {
        $ids = Proker::where(['organisation_id' => $org->id, 'term_id' => $term->id])->pluck('id');

        // approvals is polymorphic (no foreign key); everything else cascades from prokers.
        $approvables = [
            Proker::class => $ids,
            BudgetEntry::class => BudgetEntry::whereIn('proker_id', $ids)->pluck('id'),
            Task::class => Task::whereIn('proker_id', $ids)->pluck('id'),
            'App\\Models\\Document' => DB::table('documents')->whereIn('proker_id', $ids)->pluck('id'),
        ];
        foreach ($approvables as $type => $keys) {
            DB::table('approvals')->where('approvable_type', $type)->whereIn('approvable_id', $keys)->delete();
        }

        Proker::whereKey($ids)->delete();
    }

    private function seedProker(Organisation $org, Term $term, string $name, array $data, Collection $members, ?int $hod): void
    {
        $proker = Proker::create([
            'organisation_id' => $org->id,
            'term_id' => $term->id,
            'name' => $name,
            'type' => $data['type'],
            'status' => $data['status'],
            'description' => $data['description'],
            'starts_on' => $data['date'],
            'location' => $data['location'],
        ]);

        $assign = fn (string $person, string $role, ?int $division, ?int $reportsTo) => ProkerAssignment::create([
            'proker_id' => $proker->id,
            'membership_id' => $members[$person]->id,
            'proker_division_id' => $division,
            'role' => $role,
            'reports_to_id' => $reportsTo,
        ]);

        $ketupel = $members->has($data['ketupel']) ? $assign($data['ketupel'], ProkerAssignment::ROLE_KETUPEL, null, null) : null;
        if ($members->has($data['hod'])) {
            $assign($data['hod'], ProkerAssignment::ROLE_HOD, null, $ketupel?->id);
        }
        $standing = Division::where(['organisation_id' => $org->id, 'term_id' => $term->id])->pluck('id', 'name');
        $catalogue = collect(config('proker.divisions'))->keyBy('name');

        $divisions = [];
        $koors = [];
        foreach ($data['divisions'] as $divisionName => $people) {
            $present = array_values(array_filter($people, fn ($p) => $members->has($p)));
            if (! $present) {
                $this->command?->warn("No member available for {$divisionName} in {$name}; division skipped.");

                continue;
            }

            $division = ProkerDivision::create(['proker_id' => $proker->id, 'division_id' => $standing[$divisionName] ?? null, 'name' => $divisionName]);
            $divisions[$divisionName] = $division;

            $koor = $assign($present[0], ProkerAssignment::ROLE_KOORDINATOR, $division->id, $ketupel?->id);
            $koors[$divisionName] = ['assignment' => $koor->id, 'user' => $members[$present[0]]->user_id];
            foreach (array_slice($present, 1) as $person) {
                $assign($person, ProkerAssignment::ROLE_MEMBER, $division->id, $koor->id);
            }

            foreach ($catalogue[$divisionName]['jobdesc'] ?? [] as $i => $j) {
                ProkerDivisionJobdesc::create([
                    'proker_division_id' => $division->id,
                    'title' => $j['title'],
                    'days_before' => $j['h'],
                    'done' => $i < $data['jobdescDone'],
                ]);
            }

            foreach (self::TASKS[$divisionName] as [$title, $description, $days, $status, $fromHod]) {
                // A proposal that is not approved yet has not finished any work.
                $status = $data['status'] === ProkerStatus::Usulan ? 'todo' : $status;
                Task::create([
                    'proker_id' => $proker->id,
                    'proker_division_id' => $division->id,
                    'created_by' => $fromHod ? null : $koor->id,
                    'title' => $title,
                    'description' => $description,
                    'due_on' => date('Y-m-d', strtotime("2026-12-04 {$days} days")),
                    'status' => $status,
                    'from_hod' => $fromHod,
                ]);
            }
        }

        ProkerMeeting::create(['proker_id' => $proker->id, 'scope' => ProkerMeeting::SCOPE_PLENO, 'weekday' => 4, 'starts_at' => '19:00', 'place' => 'Zoom']);
        ProkerMeeting::create(['proker_id' => $proker->id, 'scope' => ProkerMeeting::SCOPE_KOOR, 'weekday' => 1, 'starts_at' => '18:30', 'place' => 'Ruang Himpunan']);

        foreach ($data['timeline'] as [$title, $from, $until, $detail]) {
            TimelineItem::create(['proker_id' => $proker->id, 'title' => $title, 'starts_on' => $from, 'ends_on' => $until, 'detail' => $detail]);
        }

        $budget = $data['status'] === ProkerStatus::Berjalan ? [...self::BUDGET, ...self::REALISATION] : self::BUDGET;
        foreach ($budget as [$kind, $type, $divisionName, $category, $description, $amount, $date, $status]) {
            if (! isset($koors[$divisionName])) {
                continue;
            }
            $status = $hod ? $status : 'pending';
            BudgetEntry::create([
                'proker_id' => $proker->id,
                'proker_division_id' => $divisions[$divisionName]->id,
                'kind' => $kind,
                'type' => $type,
                'category' => $category,
                'description' => $description,
                'amount' => $amount,
                'entry_date' => $date,
                'recorded_by' => $koors[$divisionName]['user'],
                'status' => $status,
                'decided_by' => $status === 'pending' ? null : $hod,
            ]);
        }

        foreach ($data['requests'] as [$from, $to, $title, $note, $due, $status]) {
            if (! isset($koors[$from], $koors[$to])) {
                continue;
            }
            DivisionRequest::create([
                'proker_id' => $proker->id,
                'from_proker_division_id' => $divisions[$from]->id,
                'to_proker_division_id' => $divisions[$to]->id,
                'from_user_id' => $koors[$from]['user'],
                'to_user_id' => $koors[$to]['user'],
                'title' => $title,
                'note' => $note,
                'due_on' => $due,
                'status' => $status,
            ]);
        }

        $taken = $proker->assignments()->pluck('membership_id');
        foreach (self::VACANCIES[$name] as [$divisionName, $title, $quota, $requirements, $status, $closes, $applicants]) {
            if (! isset($divisions[$divisionName])) {
                continue;
            }
            $vacancy = OprecVacancy::create([
                'proker_id' => $proker->id,
                'proker_division_id' => $divisions[$divisionName]->id,
                'title' => $title,
                'quota' => $quota,
                'requirements' => $requirements,
                'closes_at' => $closes ? "{$closes} 23:59:59" : null,
                'status' => $status,
            ]);
            // No 'accepted' rows: accepting also creates a committee assignment, which stays a live demo step.
            foreach ($applicants as [$person, $applicantStatus, $notes]) {
                if ($members->has($person) && ! $taken->contains($members[$person]->id)) {
                    OprecApplicant::create([
                        'oprec_vacancy_id' => $vacancy->id,
                        'user_id' => $members[$person]->user_id,
                        'status' => $applicantStatus,
                        'notes' => $notes,
                    ]);
                }
            }
        }
    }

    /** Create-only: an account, membership or intern row that already exists is left as it is. */
    private function seedInterns(Organisation $org, Term $term): void
    {
        $scope = ['organisation_id' => $org->id, 'term_id' => $term->id];

        foreach (self::INTERNS as [$name, $email, $divisionName, $score]) {
            $division = Division::where($scope + ['name' => $divisionName])->first();
            if (! $division) {
                continue;
            }

            // Random NIM: /register claims a passwordless account by name + NIM + email, so none of it may be guessable.
            $user = User::withTrashed()->where('email', $email)->first()
                ?? User::create(['name' => $name, 'email' => $email, 'nim' => 'DEMO-'.Str::upper(Str::random(12)), 'password' => null]);
            if ($user->trashed()) {
                continue;
            }

            $membership = Membership::where($scope + ['user_id' => $user->id])->first()
                ?? Membership::create($scope + [
                    'user_id' => $user->id,
                    'division_id' => $division->id,
                    'jobdesc_id' => Jobdesc::firstOrCreate($scope + ['division_id' => $division->id, 'title' => 'Intern'], ['level' => 'staff'])->id,
                    'status' => 'active',
                ]);

            Intern::firstOrCreate(['membership_id' => $membership->id], [
                'mentor_membership_id' => Membership::where($scope + ['division_id' => $division->id, 'status' => 'active'])
                    ->whereHas('jobdesc', fn ($q) => $q->where('level', 'koordinator'))->value('id'),
                'cohort' => 'Batch 2026',
                'score' => $score,
                'status' => 'active',
            ]);
        }
    }
}
