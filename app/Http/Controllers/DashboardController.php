<?php

namespace App\Http\Controllers;

use App\Enums\ProkerStatus;
use App\Models\DivisionRequest;
use App\Models\Membership;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\Term;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** HOD dashboard for the active term. Every figure comes from the database; empty data gives empty states. */
class DashboardController extends Controller
{
    private const BULAN = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private const KODE = [
        ProkerAssignment::ROLE_KETUPEL => 'K',
        ProkerAssignment::ROLE_PJ => 'PJ',
        ProkerAssignment::ROLE_KOORDINATOR => 'Ko',
        ProkerAssignment::ROLE_MEMBER => 'A',
    ];

    public function hod(): View
    {
        $term = Term::with('organisation')->where('is_active', true)->first();
        $today = CarbonImmutable::today();

        $prokers = $term
            ? Proker::where('term_id', $term->id)->with(['divisions.jobdescs', 'assignments.membership.user'])->orderBy('id')->get()
            : collect();
        $ids = $prokers->pluck('id')->all();

        $anggaran = $this->anggaran($ids);
        $daftar = $prokers->map(fn (Proker $p) => $this->baris($p, $anggaran[$p->id] ?? [], $today))->values();

        $aktif = $daftar->filter(fn ($p) => $p['status']->isOpen());
        $lewat = $daftar->flatMap(fn ($p) => $p['lewat']);
        $menunggu = $ids === [] ? 0 : DivisionRequest::whereIn('proker_id', $ids)->where('status', DivisionRequest::STATUS_MENUNGGU)->count();
        $diproses = $ids === [] ? 0 : DivisionRequest::whereIn('proker_id', $ids)->where('status', DivisionRequest::STATUS_DIPROSES)->count();
        $anggotaAktif = $term ? Membership::where('term_id', $term->id)->where('status', 'active')->count() : 0;

        $kpis = [
            ['Proker aktif', $aktif->count(), $aktif->filter(fn ($p) => $p['status'] === ProkerStatus::Berjalan)->count().' berjalan, '.$aktif->filter(fn ($p) => $p['status'] === ProkerStatus::Usulan)->count().' usulan'],
            ['Anggota aktif', $anggotaAktif, 'terdaftar di periode ini'],
            ['Persetujuan menunggu', $menunggu, $diproses.' sedang diproses'],
            ['Tugas lewat tenggat', $lewat->count(), $lewat->isNotEmpty() ? 'terlama '.$lewat->max().' hari' : 'belum ada yang terlambat'],
        ];

        $grup = fn (string $g) => $daftar->filter(fn ($p) => $p['status']->group() === $g)->count();
        $tabs = [
            'semua' => ['Semua proker', $daftar->count()],
            'berjalan' => ['Berjalan', $grup('berjalan')],
            'usulan' => ['Usulan', $grup('usulan')],
            'selesai' => ['Selesai', $grup('selesai')],
        ];

        // Budget chart in millions of rupiah, only prokers that have budget entries.
        $grafik = $daftar
            ->filter(fn ($p) => $p['rencana'] > 0 || $p['realisasi'] > 0)
            ->map(fn ($p) => ['nama' => $p['nama'], 'rencana' => $p['rencana'] / 1e6, 'realisasi' => $p['realisasi'] / 1e6])
            ->values();
        $maks = $grafik->flatMap(fn ($g) => [$g['rencana'], $g['realisasi']])->max() ?? 0;
        $skalaMaks = $maks > 0 ? ceil($maks / 10) * 10 : 0;

        // Workload: columns are the prokers with a committee being built or running.
        $kolom = $daftar->filter(fn ($p) => in_array($p['status'], [ProkerStatus::Berjalan, ProkerStatus::PembentukanPanitia], true))->values();
        $beban = $prokers
            ->filter(fn (Proker $p) => $p->status->isOpen())
            ->flatMap(fn (Proker $p) => $p->assignments->map(fn ($a) => [
                'proker' => $p->id,
                'membership' => $a->membership_id,
                'nama' => $a->membership?->user?->name,
                'kode' => self::KODE[$a->role] ?? '–',
            ]))
            ->filter(fn ($r) => $r['nama'] !== null)
            ->groupBy('membership')
            ->map(fn (Collection $r) => [
                'nama' => $r->first()['nama'],
                'roles' => $r->count(),
                'peran' => $r->pluck('kode', 'proker')->all(),
            ])
            ->sortByDesc('roles')
            ->take(6)
            ->values();

        $persetujuan = $ids === [] ? collect() : DivisionRequest::with(['proker', 'fromUser', 'toDivision'])
            ->whereIn('proker_id', $ids)
            ->where('status', DivisionRequest::STATUS_MENUNGGU)
            ->orderBy('id')
            ->limit(3)
            ->get()
            ->map(fn (DivisionRequest $r) => [
                'judul' => $r->title,
                'proker' => $r->proker?->name ?? '–',
                'dari' => $r->fromUser?->name ?? '–',
                'ke' => $r->toDivision?->name ?? '–',
                'tenggat' => $r->due_on ? $this->tanggal($r->due_on) : null,
            ]);

        $segera = $daftar
            ->filter(fn ($p) => $p['hariH'] && $p['status']->isOpen() && $this->selisihHari($p['hariH'], $today) >= 0)
            ->sortBy('hariH')
            ->take(4)
            ->values()
            ->map(fn ($p) => [
                'judul' => 'Hari-H '.$p['nama'],
                'tanggal' => $p['hariH']->day.' '.self::BULAN[$p['hariH']->month],
                'sisa' => $this->sisaHari($this->selisihHari($p['hariH'], $today)),
            ]);

        return view('dashboard', [
            'periode' => implode(' · ', array_filter([$term?->organisation?->name, $term ? 'Periode '.$term->name : null])) ?: 'Belum ada periode aktif',
            'tabs' => $tabs,
            'kpis' => $kpis,
            'daftar' => $daftar,
            'grafik' => $grafik,
            'skalaMaks' => $skalaMaks,
            'kolom' => $kolom,
            'beban' => $beban,
            'persetujuan' => $persetujuan,
            'menunggu' => $menunggu,
            'segera' => $segera,
        ]);
    }

    /** One proker as the dashboard shows it. */
    private function baris(Proker $p, array $anggaran, CarbonImmutable $today): array
    {
        // Creation writes starts_on, ProkerSeeder writes ends_on: take whichever is set.
        $hariH = $p->starts_on ?? $p->ends_on;
        $rencana = $anggaran['planned'] ?? 0;
        $realisasi = $anggaran['actual'] ?? 0;

        // Overdue jobdesc: not done and its deadline (Hari-H minus days_before) is already past.
        $lewat = [];
        if ($hariH && $p->status->isOpen()) {
            foreach ($p->divisions as $d) {
                foreach ($d->jobdescs as $j) {
                    $tenggat = $hariH->copy()->subDays($j->days_before)->startOfDay();
                    if (! $j->done && $tenggat->lt($today)) {
                        $lewat[] = (int) $tenggat->diffInDays($today, false);
                    }
                }
            }
        }

        $divisi = $p->divisions->map(function ($d) use ($p) {
            $tugas = $p->assignments->where('proker_division_id', $d->id);

            return [
                'nama' => $d->name,
                'koor' => $this->nama($tugas->where('role', ProkerAssignment::ROLE_KOORDINATOR)),
                'anggota' => $this->nama($tugas->where('role', ProkerAssignment::ROLE_MEMBER)),
            ];
        })->values()->all();

        return [
            'id' => $p->id,
            'nama' => $p->name,
            'jenis' => $p->type === 'new' ? 'Baru' : 'Ulangi',
            'status' => $p->status,
            'ketupel' => $this->pemegang($p, ProkerAssignment::ROLE_KETUPEL),
            'pj' => $this->pemegang($p, ProkerAssignment::ROLE_PJ),
            'lokasi' => $p->location,
            'hariH' => $hariH,
            'hariHTanggal' => $hariH ? $this->tanggal($hariH) : null,
            'divisi' => $divisi,
            'koor' => collect($divisi)->sum(fn ($d) => count($d['koor'])),
            'anggota' => collect($divisi)->sum(fn ($d) => count($d['anggota'])),
            'rencana' => $rencana,
            'realisasi' => $realisasi,
            'persen' => $rencana > 0 && $realisasi > 0 ? (int) round($realisasi / $rencana * 100) : null,
            'lewat' => $lewat,
        ];
    }

    /** Budget totals per proker, in rupiah: ['planned' => int, 'actual' => int]. budget_entries has no model yet. */
    private function anggaran(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $hasil = [];
        DB::table('budget_entries')
            ->where('type', 'expense')
            ->whereIn('proker_id', $ids)
            ->groupBy('proker_id', 'kind')
            ->get(['proker_id', 'kind', DB::raw('SUM(amount) as total')])
            ->each(function ($r) use (&$hasil) {
                $hasil[$r->proker_id][$r->kind] = (int) $r->total;
            });

        return $hasil;
    }

    private function pemegang(Proker $p, string $peran): ?string
    {
        return $p->assignments->firstWhere('role', $peran)?->membership?->user?->name;
    }

    /** @return list<string> */
    private function nama(Collection $tugas): array
    {
        return $tugas->map(fn ($a) => $a->membership?->user?->name)->filter()->values()->all();
    }

    private function tanggal(CarbonInterface $tanggal): string
    {
        return $tanggal->day.' '.self::BULAN[$tanggal->month].' '.$tanggal->year;
    }

    /** Whole days from today to the date: positive = still to come, negative = already past. */
    private function selisihHari(CarbonInterface $tanggal, CarbonImmutable $today): int
    {
        return (int) $today->diffInDays($tanggal->copy()->startOfDay(), false);
    }

    private function sisaHari(int $selisih): string
    {
        return match (true) {
            $selisih > 0 => $selisih.' hari lagi',
            $selisih === 0 => 'hari ini',
            default => abs($selisih).' hari yang lalu',
        };
    }
}
