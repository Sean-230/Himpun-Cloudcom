@extends('layouts.app')
@section('title', 'Detail periode '.$term->name.' — Himpun')

@php
    use App\Models\BudgetEntry;
    use App\Models\DivisionRequest;
    use App\Models\ProkerAssignment;

    $ticketPill = [
        DivisionRequest::STATUS_MENUNGGU => 'bg-[#fbf0dc] text-warn',
        DivisionRequest::STATUS_DIPROSES => 'bg-[#e8f0f7] text-actual',
        DivisionRequest::STATUS_SELESAI => 'bg-[#e6f4ec] text-good',
        DivisionRequest::STATUS_DITOLAK => 'bg-black/5 text-muted',
    ];
    $names = fn ($assignments) => $assignments->map(fn ($a) => $a->membership?->user?->name)->filter()->implode(', ') ?: '–';
    $allRequests = $requests->flatten(1);
    $totals = [
        ['Proker', $prokers->count()],
        ['Jobdesc selesai', $progress->sum('done').' dari '.$progress->sum('total')],
        ['Jobdesc terlambat', $progress->sum('overdue')],
        ['Tiket belum selesai', $allRequests->whereIn('status', [DivisionRequest::STATUS_MENUNGGU, DivisionRequest::STATUS_DIPROSES])->count().' dari '.$allRequests->count()],
    ];
@endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <a href="{{ route('dosen.index') }}" class="text-[13px] text-muted hover:text-ink">← Periode</a>
        <h1 class="mt-1 text-[22px] font-semibold leading-tight">Periode {{ $term->name }}</h1>
        <p class="mt-0.5 text-muted">{{ $org->name }} · {{ $term->starts_on->translatedFormat('d M Y') }} – {{ $term->ends_on->translatedFormat('d M Y') }} · {{ $term->is_active ? 'Aktif' : 'Tidak aktif' }}</p>
    </div>

    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-line bg-line lg:grid-cols-4">
        @foreach ($totals as [$label, $value])
            <div class="bg-white p-4">
                <dt class="text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-[22px] leading-none tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @forelse ($prokers as $proker)
        @php
            $p = $progress[$proker->id];
            $tickets = $requests->get($proker->id, collect());
            $role = fn (string $r) => $proker->assignments->where('role', $r);
        @endphp
        <details class="rounded-xl border border-line p-5">
            <summary class="cursor-pointer">
                <span class="text-base font-semibold">{{ $proker->name }}</span>
                <span class="ml-2 rounded-full px-2 py-0.5 text-[13px] {{ $proker->status->pillClass() }}">{{ $proker->status->label() }}</span>
                <span class="mt-1 block text-[13px] text-muted">
                    Hari-H {{ $proker->starts_on?->translatedFormat('d M Y') ?? 'belum ditentukan' }} ·
                    {{ $p['done'] }} dari {{ $p['total'] }} jobdesc selesai ·
                    {{ $p['overdue'] }} terlambat · {{ $tickets->count() }} tiket
                </span>
                <progress class="mt-2 block h-1.5 w-full" max="{{ max($p['total'], 1) }}" value="{{ $p['done'] }}" aria-label="Progres {{ $proker->name }}"></progress>
            </summary>

            <p class="mt-4 text-[13px]">PJ: {{ $names($role(ProkerAssignment::ROLE_KETUPEL)) }}</p>
            <p class="mt-1 text-[13px]">HOD Proker: {{ $names($role(ProkerAssignment::ROLE_HOD)) }}</p>
            @php $budget = BudgetEntry::totals($proker->budgetEntries); @endphp
            <p class="mt-1 text-[13px]">Anggaran: rencana {{ BudgetEntry::rupiah($budget['rencana']) }} · realisasi {{ BudgetEntry::rupiah($budget['realisasi']) }} · pemasukan {{ BudgetEntry::rupiah($budget['pemasukan']) }} · sisa kas {{ BudgetEntry::rupiah($budget['sisa']) }}</p>

            <h2 class="mt-4 text-sm font-semibold">Panitia dan jobdesc per divisi</h2>
            @forelse ($proker->divisions as $division)
                @php $inDivision = $proker->assignments->where('proker_division_id', $division->id); @endphp
                <div class="mt-3 border-t border-line pt-3 text-[13px]">
                    <p class="font-medium">{{ $division->name }}</p>
                    <p class="text-muted">Koordinator: {{ $names($inDivision->where('role', ProkerAssignment::ROLE_KOORDINATOR)) }}</p>
                    <p class="text-muted">Anggota: {{ $names($inDivision->where('role', ProkerAssignment::ROLE_MEMBER)) }}</p>
                    <ul class="mt-1">
                        @foreach ($division->jobdescs as $job)
                            <li class="{{ $job->done ? 'text-good' : '' }}">{{ $job->done ? '✓' : '○' }} {{ $job->title }}<span class="sr-only">{{ $job->done ? ' (selesai)' : ' (belum selesai)' }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="mt-2 text-[13px] text-muted">Belum ada divisi.</p>
            @endforelse

            <h2 class="mt-5 text-sm font-semibold">Tiket (request antar divisi)</h2>
            @if ($tickets->isEmpty())
                <p class="mt-2 text-[13px] text-muted">Belum ada tiket.</p>
            @else
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-left text-[13px]">
                        <thead class="text-muted">
                            <tr class="border-b border-line">
                                <th class="py-2 pr-3 font-medium">Judul</th>
                                <th class="py-2 pr-3 font-medium">Dari</th>
                                <th class="py-2 pr-3 font-medium">Untuk</th>
                                <th class="py-2 pr-3 font-medium">Tenggat</th>
                                <th class="py-2 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tickets as $ticket)
                                <tr class="border-b border-line/60">
                                    <td class="py-2 pr-3">{{ $ticket->title }}</td>
                                    <td class="py-2 pr-3">{{ $ticket->fromUser?->name ?? '–' }} · {{ $ticket->fromDivision?->name ?? '–' }}</td>
                                    <td class="py-2 pr-3">{{ $ticket->toUser?->name ?? '–' }} · {{ $ticket->toDivision?->name ?? '–' }}</td>
                                    <td class="py-2 pr-3">{{ $ticket->due_on?->translatedFormat('d M Y') ?? '–' }}</td>
                                    <td class="py-2"><span class="rounded-full px-2 py-0.5 {{ $ticketPill[$ticket->status] ?? '' }}">{{ $ticket->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </details>
    @empty
        <p class="rounded-xl border border-line p-5 text-muted">Belum ada proker di periode ini.</p>
    @endforelse
</div>
@endsection
