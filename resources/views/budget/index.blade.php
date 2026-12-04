@extends('layouts.app')
@section('title', 'Anggaran — Himpun')

@php use App\Models\BudgetEntry; @endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-[22px] font-semibold leading-tight">Anggaran</h1>
        <p class="mt-0.5 text-muted">Rencana (proposal) dan realisasi (LPJ) per proker. Total hanya menghitung yang sudah di-ACC HOD.</p>
    </div>

    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-line bg-line lg:grid-cols-4">
        @foreach (['Rencana' => 'rencana', 'Realisasi' => 'realisasi', 'Pemasukan' => 'pemasukan', 'Sisa kas' => 'sisa'] as $label => $key)
            <div class="bg-white p-4">
                <dt class="text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-[20px] leading-none tabular-nums {{ $totals[$key] < 0 ? 'text-bad' : '' }}">{{ BudgetEntry::rupiah($totals[$key]) }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="overflow-x-auto rounded-xl border border-line p-5">
        <table class="w-full text-left text-[13px]">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="py-2 pr-3 font-medium">Proker</th>
                    <th class="py-2 pr-3 text-right font-medium">Budget</th>
                    <th class="py-2 pr-3 text-right font-medium">Rencana</th>
                    <th class="py-2 pr-3 text-right font-medium">Realisasi</th>
                    <th class="py-2 pr-3 text-right font-medium">Terpakai</th>
                    <th class="py-2 pr-3 text-right font-medium">Pemasukan</th>
                    <th class="py-2 pr-3 text-right font-medium">Sisa kas</th>
                    <th class="py-2 text-right font-medium">Menunggu ACC</th>
                </tr>
            </thead>
            <tbody class="tabular-nums">
                @forelse ($rows as $row)
                    <tr class="border-b border-line/60">
                        <td class="py-2 pr-3"><a href="{{ route('budget.show', $row['proker']) }}" class="font-medium text-accent hover:underline">{{ $row['proker']->name }}</a></td>
                        <td class="py-2 pr-3 text-right">
                            {{ $row['cap']['limit'] === null ? '–' : BudgetEntry::rupiah($row['cap']['limit']) }}
                            @if ($row['cap']['over'])<span class="block text-[13px] text-bad">Melebihi budget</span>@endif
                        </td>
                        <td class="py-2 pr-3 text-right">{{ BudgetEntry::rupiah($row['rencana']) }}</td>
                        <td class="py-2 pr-3 text-right">{{ BudgetEntry::rupiah($row['realisasi']) }}</td>
                        <td class="py-2 pr-3 text-right {{ $row['persen'] > 100 ? 'text-bad' : '' }}">{{ $row['persen'] === null ? '–' : $row['persen'].'%' }}</td>
                        <td class="py-2 pr-3 text-right">{{ BudgetEntry::rupiah($row['pemasukan']) }}</td>
                        <td class="py-2 pr-3 text-right {{ $row['sisa'] < 0 ? 'text-bad' : '' }}">{{ BudgetEntry::rupiah($row['sisa']) }}</td>
                        <td class="py-2 text-right">{{ $row['proker']->budgetEntries->where('status', 'pending')->count() ?: '–' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-3 text-muted">Belum ada proker.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
@endsection
