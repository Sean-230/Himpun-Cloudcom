@extends('layouts.app')
@section('title', 'Ringkasan — Himpun')

@php
    // Data comes from App\Http\Controllers\DashboardController::hod().
    $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');
@endphp

@section('content')
<div x-data="{ tab: 'semua', open: null }">
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-[22px] font-semibold leading-tight">Ringkasan</h1>
        <p class="mt-0.5 text-muted">{{ $periode }}</p>
    </div>
    <a href="{{ route('proker.create') }}" class="inline-flex h-9 items-center rounded-[10px] bg-accent px-4 font-medium text-white">Buat proker</a>
</div>

<div class="mt-5 border-b border-line">
    <div class="flex gap-5 overflow-x-auto" role="tablist">
        @foreach ($tabs as $key => [$label, $count])
            <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                    class="-mb-px whitespace-nowrap border-b-2 pb-2.5"
                    :class="tab === '{{ $key }}' ? 'border-accent font-medium' : 'border-transparent text-muted hover:text-ink'">{{ $label }} <span class="tabular-nums text-muted">{{ $count }}</span></button>
        @endforeach
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_384px]">
    <div class="flex min-w-0 flex-col gap-4">
        {{-- KPI strip: one container, equal cells, 1px dividers. Type only, no tiles. --}}
        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-line bg-line lg:grid-cols-4">
            @foreach ($kpis as [$label, $value, $caption])
                <div class="bg-white p-4">
                    <dt class="text-muted">{{ $label }}</dt>
                    <dd class="mt-1 text-[28px] font-normal leading-none tabular-nums">{{ $value }}</dd>
                    <p class="mt-2 text-[13px] text-muted">{{ $caption }}</p>
                </div>
            @endforeach
        </dl>

        {{-- Every proker; a row opens to show who fills each division. --}}
        <section class="rounded-xl border border-line p-5">
            <h2 class="text-base font-semibold">Semua proker</h2>
            <p class="mt-0.5 text-[13px] text-muted">Klik nama proker untuk melihat siapa mengisi tiap divisi.</p>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[620px] text-left">
                    <thead class="text-[13px] text-muted">
                        <tr>
                            <th class="py-2 font-normal">Proker</th>
                            <th class="py-2 font-normal">Hari-H</th>
                            <th class="py-2 font-normal">Status</th>
                            <th class="py-2 font-normal">Panitia</th>
                            <th class="py-2 text-right font-normal">Anggaran terpakai</th>
                        </tr>
                    </thead>
                    @forelse ($daftar as $p)
                        <tbody :hidden="! ['semua', '{{ $p['status']->group() }}'].includes(tab)" class="border-t border-line align-top">
                            <tr>
                                <td class="py-3 pr-3">
                                    <button type="button" @click="open = open === {{ $p['id'] }} ? null : {{ $p['id'] }}" :aria-expanded="open === {{ $p['id'] }}" class="flex items-start gap-1.5 text-left font-medium hover:underline">
                                        <svg class="mt-0.5 size-4 shrink-0 text-muted transition-transform" :class="open === {{ $p['id'] }} && 'rotate-90'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                                        <span>{{ $p['nama'] }} <span class="font-normal text-muted">· {{ $p['jenis'] }}</span></span>
                                    </button>
                                    <p class="ml-[22px] text-[13px]">{{ $p['ketupel'] ? 'Ketupel: '.$p['ketupel'] : 'Ketupel belum ditunjuk' }}</p>
                                </td>
                                <td class="whitespace-nowrap py-3 pr-3 tabular-nums">{{ $p['hariHTanggal'] ?? '–' }}</td>
                                <td class="py-3 pr-3"><span class="whitespace-nowrap rounded-full px-2 py-0.5 text-[13px] {{ $p['status']->pillClass() }}">{{ $p['status']->label() }}</span></td>
                                <td class="py-3 pr-3">
                                    {{ count($p['divisi']) }} divisi
                                    <p class="text-[13px] tabular-nums text-muted">{{ $p['koor'] }} koordinator · {{ $p['anggota'] }} anggota</p>
                                </td>
                                <td class="py-3 text-right tabular-nums">
                                    @if ($p['persen'] !== null)
                                        {{ $p['persen'] }}%
                                        <p class="text-[13px] text-muted">{{ $rp($p['realisasi']) }}</p>
                                    @else
                                        <span class="text-muted">–</span>
                                        <p class="text-[13px] text-muted">{{ $p['rencana'] > 0 ? 'dari '.$rp($p['rencana']) : 'belum ada anggaran' }}</p>
                                    @endif
                                </td>
                            </tr>
                            <tr x-show="open === {{ $p['id'] }}" x-cloak>
                                <td colspan="5" class="pb-4 pl-[22px]">
                                    <p class="mb-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px] text-muted">
                                        <span>PJ: {{ $p['pj'] ?? 'belum ditunjuk' }} · {{ $p['lokasi'] ?? 'lokasi belum diisi' }}</span>
                                        <a href="{{ route('proker.show', $p['id']) }}" class="font-medium text-accent hover:underline">Buka detail proker →</a>
                                    </p>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        @forelse ($p['divisi'] as $div)
                                            <div class="rounded-lg border border-line p-3">
                                                <p class="font-medium">{{ $div['nama'] }}</p>
                                                <p class="mt-1 text-[13px] {{ $div['koor'] ? '' : 'text-muted' }}">{{ $div['koor'] ? 'Koordinator: '.implode(', ', $div['koor']) : 'Belum ada koordinator' }}</p>
                                                <p class="text-[13px] text-muted">{{ $div['anggota'] ? count($div['anggota']).' anggota: '.implode(', ', $div['anggota']) : 'Belum ada anggota' }}</p>
                                            </div>
                                        @empty
                                            <p class="text-[13px] text-muted">Belum ada divisi.</p>
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    @empty
                        <tbody>
                            <tr>
                                <td colspan="5" class="py-4 text-muted">Belum ada proker di periode ini.</td>
                            </tr>
                        </tbody>
                    @endforelse
                </table>
            </div>
        </section>

        {{-- The largest chart: plan against actual spend. --}}
        <section class="rounded-xl border border-line p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-base font-semibold">Anggaran rencana vs realisasi per proker</h2>
                <p class="flex items-center gap-4 text-[13px] text-muted">
                    <span class="flex items-center gap-1.5"><i class="size-2.5 rounded-sm bg-planned"></i>Rencana</span>
                    <span class="flex items-center gap-1.5"><i class="size-2.5 rounded-sm bg-actual"></i>Realisasi</span>
                </p>
            </div>
            @if ($skalaMaks > 0)
                <div class="relative mt-6 h-56">
                    @foreach ([0, 1, 2, 3] as $line)
                        <div class="absolute inset-x-0 border-t border-line/70" style="bottom: {{ $line * 33.33 }}%"></div>
                    @endforeach
                    <div class="relative flex h-full items-end justify-around">
                        @foreach ($grafik as $g)
                            <div class="flex h-full flex-1 items-end justify-center gap-1">
                                @foreach ([[$g['rencana'], 'bg-planned'], [$g['realisasi'], 'bg-actual']] as [$v, $colour])
                                    <div class="flex h-full w-4 flex-col items-center justify-end sm:w-8">
                                        <span class="mb-1 text-[13px] tabular-nums text-muted">{{ $v > 0 ? number_format($v, 1, ',', '.') : '–' }}</span>
                                        <div class="w-full rounded-t {{ $colour }}" style="height: {{ $v / $skalaMaks * 88 }}%"></div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="mt-2 flex justify-around text-[13px] text-muted">
                    @foreach ($grafik as $g)
                        <span class="flex-1 px-1 text-center">{{ $g['nama'] }}</span>
                    @endforeach
                </div>
                <p class="mt-3 text-[13px] text-muted">Dalam juta rupiah. Hanya proker yang sudah punya entri anggaran yang ditampilkan.</p>
            @else
                <p class="mt-6 text-[13px] text-muted">Belum ada data anggaran. Grafik muncul setelah entri anggaran dicatat.</p>
            @endif
        </section>

        <section class="rounded-xl border border-line p-5">
            <h2 class="text-base font-semibold">Beban kerja anggota lintas proker</h2>
            <p class="mt-0.5 text-[13px] text-muted">K = Ketupel · PJ = Penanggung jawab · Ko = Koordinator · A = Anggota</p>
            @if ($kolom->isNotEmpty() && $beban->isNotEmpty())
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[520px] text-left">
                        <thead class="text-[13px] text-muted">
                            <tr>
                                <th class="py-2 font-normal">Anggota</th>
                                @foreach ($kolom as $c)
                                    <th class="py-2 font-normal">{{ $c['nama'] }}</th>
                                @endforeach
                                <th class="py-2 text-right font-normal">Peran aktif</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($beban as $m)
                                <tr class="border-t border-line">
                                    <td class="py-2.5">
                                        <span class="flex items-center gap-2"><x-avatar :name="$m['nama']" />{{ $m['nama'] }}</span>
                                    </td>
                                    @foreach ($kolom as $c)
                                        @php $peran = $m['peran'][$c['id']] ?? null; @endphp
                                        <td @class(['py-2.5 tabular-nums', 'text-muted' => $peran === null || $peran === 'A'])>{{ $peran ?? '–' }}</td>
                                    @endforeach
                                    <td class="py-2.5 text-right tabular-nums">
                                        @if ($m['roles'] >= 3)
                                            <span class="rounded-full bg-[#fbf0dc] px-2 py-0.5 text-[13px] text-warn">{{ $m['roles'] }} peran</span>
                                        @else
                                            {{ $m['roles'] }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="mt-3 text-[13px] text-muted">Belum ada anggota yang punya peran di proker aktif.</p>
            @endif
        </section>
    </div>

    <aside class="flex min-w-0 flex-col gap-6">
        <section>
            <h2 class="mb-2 text-base font-semibold">Menunggu persetujuanmu</h2>
            <ul class="rounded-xl border border-line">
                @forelse ($persetujuan as $r)
                    <li class="flex flex-col gap-2 p-4 {{ $loop->first ? '' : 'border-t border-line' }}">
                        <p class="font-medium">{{ $r['judul'] }}</p>
                        <p class="flex items-center gap-2 text-[13px] text-muted"><x-avatar :name="$r['dari']" />{{ $r['dari'] }} → {{ $r['ke'] }} · {{ $r['proker'] }}</p>
                        @if ($r['tenggat'])
                            <p class="text-[13px] text-muted">Tenggat {{ $r['tenggat'] }}</p>
                        @endif
                    </li>
                @empty
                    <li class="p-4 text-[13px] text-muted">Tidak ada persetujuan yang menunggu.</li>
                @endforelse
            </ul>
            @if ($menunggu > 0)
                <a href="{{ route('request.index') }}" class="mt-3 inline-flex h-[30px] w-full items-center justify-center rounded-lg px-3 text-[13px] ring-1 ring-line hover:bg-black/5">Lihat semua ({{ $menunggu }})</a>
            @endif
        </section>

        <section>
            <h2 class="mb-2 text-base font-semibold">Segera</h2>
            <ul class="rounded-xl border border-line">
                @forelse ($segera as $s)
                    <li class="flex items-center gap-3 p-4 {{ $loop->first ? '' : 'border-t border-line' }}">
                        <span class="w-12 shrink-0 tabular-nums text-muted">{{ $s['tanggal'] }}</span>
                        <span class="min-w-0 flex-1">{{ $s['judul'] }}</span>
                        <span class="shrink-0 text-[13px] tabular-nums text-muted">{{ $s['sisa'] }}</span>
                    </li>
                @empty
                    <li class="p-4 text-[13px] text-muted">Belum ada Hari-H yang akan datang.</li>
                @endforelse
            </ul>
        </section>
    </aside>
</div>
</div>
@endsection
