@extends('layouts.app')
@section('title', 'Anggaran '.$proker->name.' — Himpun')

@php use App\Models\BudgetEntry; @endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <a href="{{ route('budget.index') }}" class="text-[13px] text-muted hover:text-ink">← Anggaran</a>
        <h1 class="mt-1 text-[22px] font-semibold leading-tight">{{ $proker->name }}</h1>
        <p class="mt-0.5 text-muted">{{ $canRecord ? 'Ajukan rencana dan realisasi anggaran.' : ($canDecide ? 'ACC atau tolak pengajuan koordinator.' : 'Hanya koordinator proker ini yang bisa mengajukan anggaran.') }} Total hanya menghitung entri yang sudah di-ACC HOD.</p>
    </div>

    @if (session('success'))
        <div role="status" class="rounded-xl border border-line bg-[#e6f4ec] px-4 py-3 text-[13px] text-good">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-line bg-[#fff2f2] px-4 py-3 text-[13px] text-bad">{{ $errors->first() }}</div>
    @endif

    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-line bg-line lg:grid-cols-4">
        @foreach (['Rencana' => 'rencana', 'Realisasi' => 'realisasi', 'Pemasukan' => 'pemasukan', 'Sisa kas' => 'sisa'] as $label => $key)
            <div class="bg-white p-4">
                <dt class="text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-[20px] leading-none tabular-nums {{ $totals[$key] < 0 ? 'text-bad' : '' }}">{{ BudgetEntry::rupiah($totals[$key]) }}</dd>
                @if ($key === 'realisasi' && $totals['persen'] !== null)
                    <p class="mt-1 text-[13px] {{ $totals['persen'] > 100 ? 'text-bad' : 'text-muted' }}">{{ $totals['persen'] }}% dari rencana</p>
                @endif
            </div>
        @endforeach
    </dl>

    @php
        $limit = $cap['limit'];
        $bar = min($cap['percent'] ?? 0, 100);
        $plannedOver = $limit !== null && $totals['rencana'] > $limit;
        $note = $cap['over'] ? ' · Melebihi budget '.BudgetEntry::rupiah(-$cap['remaining']) : (($cap['percent'] ?? 0) >= 80 ? ' · Mendekati budget' : '');
        $tone = $cap['over'] ? 'text-bad' : (($cap['percent'] ?? 0) >= 80 ? 'text-warn' : 'text-muted');
    @endphp
    <section class="rounded-xl border border-line p-5">
        <h2 class="text-base font-semibold">Budget dari HOD</h2>
        @if ($limit === null)
            <p class="mt-2 text-[13px] text-muted">Budget belum diatur HOD.</p>
        @else
            <dl class="mt-3 grid grid-cols-2 gap-4 lg:grid-cols-3">
                <div><dt class="text-muted">Budget</dt><dd class="mt-1 text-[20px] leading-none tabular-nums">{{ BudgetEntry::rupiah($limit) }}</dd></div>
                <div><dt class="text-muted">Realisasi</dt><dd class="mt-1 text-[20px] leading-none tabular-nums">{{ BudgetEntry::rupiah($cap['realisasi']) }}</dd></div>
                <div><dt class="text-muted">Sisa budget</dt><dd class="mt-1 text-[20px] leading-none tabular-nums {{ $cap['over'] ? 'text-bad' : '' }}">{{ BudgetEntry::rupiah($cap['remaining']) }}</dd></div>
            </dl>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-black/10" role="progressbar" aria-label="Realisasi terhadap budget" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $bar }}">
                <div class="h-full rounded-full {{ $cap['over'] ? 'bg-bad' : 'bg-accent' }}" style="width: {{ $bar }}%"></div>
            </div>
            <p class="mt-1 text-[13px] {{ $tone }}">{{ $cap['percent'] }}% terpakai{{ $note }}</p>
            @if ($plannedOver)
                <p class="mt-1 text-[13px] text-warn">Rencana melebihi budget {{ BudgetEntry::rupiah($totals['rencana'] - $limit) }}</p>
            @endif
        @endif
        @if ($canDecide)
            <form method="POST" action="{{ route('budget.limit', $proker) }}" class="mt-4 flex flex-wrap items-end gap-3 text-[13px]">
                @csrf
                @method('PATCH')
                <label class="flex flex-col gap-1">Budget proker (Rp)
                    <input type="number" name="budget_limit" min="0" max="100000000000" step="1" value="{{ old('budget_limit', $limit) }}" class="h-9 rounded-lg border border-line px-3 tabular-nums">
                </label>
                <button type="submit" class="h-9 rounded-lg bg-accent px-4 font-medium text-white">Simpan budget</button>
                <span class="text-muted">Kosongkan untuk menghapus budget.</span>
            </form>
        @endif
    </section>

    @if ($byDivision->isNotEmpty())
        <section class="overflow-x-auto rounded-xl border border-line p-5">
            <h2 class="text-base font-semibold">Pengeluaran per divisi</h2>
            <table class="mt-3 w-full text-left text-[13px]">
                <thead class="text-muted">
                    <tr class="border-b border-line">
                        <th class="py-2 pr-3 font-medium">Divisi</th>
                        <th class="py-2 pr-3 text-right font-medium">Rencana</th>
                        <th class="py-2 pr-3 text-right font-medium">Realisasi</th>
                        <th class="py-2 text-right font-medium">Selisih</th>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    @foreach ($byDivision as $division => $row)
                        @php $selisih = $row['rencana'] - $row['realisasi']; @endphp
                        <tr class="border-b border-line/60">
                            <td class="py-2 pr-3">{{ $division }}</td>
                            <td class="py-2 pr-3 text-right">{{ BudgetEntry::rupiah($row['rencana']) }}</td>
                            <td class="py-2 pr-3 text-right">{{ BudgetEntry::rupiah($row['realisasi']) }}</td>
                            <td class="py-2 text-right {{ $selisih < 0 ? 'text-bad' : 'text-good' }}">{{ BudgetEntry::rupiah($selisih) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    @if ($canRecord)
        <form method="POST" action="{{ route('budget.store', $proker) }}" class="grid gap-3 rounded-xl border border-line p-5 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <h2 class="text-base font-semibold sm:col-span-2 lg:col-span-3">Tambah entri</h2>
            @include('budget._fields', ['entry' => null])
            <div class="text-right sm:col-span-2 lg:col-span-3">
                <button type="submit" class="h-9 rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Simpan entri</button>
            </div>
        </form>
    @endif

    <section class="rounded-xl border border-line p-5">
        <h2 class="text-base font-semibold">Daftar entri</h2>
        <ul class="mt-2">
            @forelse ($entries as $entry)
                <li class="border-b border-line/60 py-3">
                    @php $badge = ['approved' => 'text-good', 'rejected' => 'text-bad'][$entry->status] ?? 'text-muted'; @endphp
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-medium">{{ $entry->category }}</p>
                            <p class="text-[13px] text-muted">
                                {{ BudgetEntry::KINDS[$entry->kind] ?? $entry->kind }} · {{ BudgetEntry::TYPES[$entry->type] ?? $entry->type }} ·
                                {{ $entry->prokerDivision?->name ?? 'Umum' }} · {{ $entry->entry_date?->translatedFormat('d M Y') ?? 'tanpa tanggal' }}
                                @if ($entry->recorder) · dicatat {{ $entry->recorder->name }} @endif
                            </p>
                            @if ($entry->description)
                                <p class="text-[13px] text-muted">{{ $entry->description }}</p>
                            @endif
                        </div>
                        <div class="text-right">
                            <p class="tabular-nums {{ $entry->type === 'income' ? 'text-good' : '' }}">{{ BudgetEntry::rupiah($entry->amount) }}</p>
                            <p class="text-[13px] {{ $badge }}">{{ BudgetEntry::STATUSES[$entry->status] ?? $entry->status }}</p>
                        </div>
                    </div>
                    @if ($canDecide)
                        <form method="POST" action="{{ route('budget.decide', [$proker, $entry]) }}" class="mt-2 flex justify-end gap-2 text-[13px]">
                            @csrf
                            @method('PATCH')
                            @if ($entry->status !== 'rejected')
                                <button type="submit" name="status" value="rejected" class="h-9 rounded-lg border border-line px-4 font-medium text-bad hover:bg-black/5">Tolak</button>
                            @endif
                            @if ($entry->status !== 'approved')
                                <button type="submit" name="status" value="approved" class="h-9 rounded-lg bg-accent px-4 font-medium text-white">ACC</button>
                            @endif
                        </form>
                    @endif
                    @if ($canRecord && $entry->status !== 'approved')
                        <details class="mt-2 text-[13px]">
                            <summary class="cursor-pointer text-accent">Ubah atau hapus</summary>
                            <form method="POST" action="{{ route('budget.update', [$proker, $entry]) }}" class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                @csrf
                                @method('PATCH')
                                @include('budget._fields', ['entry' => $entry])
                                <div class="text-right sm:col-span-2 lg:col-span-3">
                                    <button type="submit" class="h-9 rounded-lg border border-line px-4 font-medium hover:bg-black/5">Simpan perubahan</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('budget.destroy', [$proker, $entry]) }}" class="mt-2 text-right" onsubmit="return confirm('Hapus entri anggaran ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-bad hover:underline">Hapus entri</button>
                            </form>
                        </details>
                    @endif
                </li>
            @empty
                <li class="py-2 text-[13px] text-muted">Belum ada entri.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
