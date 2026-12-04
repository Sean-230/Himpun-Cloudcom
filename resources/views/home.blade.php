@extends('layouts.app')
@section('title', 'Dashboard — Himpun')

@php
    use App\Models\ProkerAssignment;
    use App\Models\ProkerMeeting;
    use App\Models\Task;

    $pill = [
        'Menunggu' => 'bg-[#fbf0dc] text-warn',
        'Diproses' => 'bg-[#e8f0f7] text-actual',
        'Selesai'  => 'bg-[#e6f4ec] text-good',
        'Ditolak'  => 'bg-black/5 text-muted',
    ];
    $roles = [ProkerAssignment::ROLE_KETUPEL => 'Ketupel', ProkerAssignment::ROLE_HOD => 'HOD Proker', ProkerAssignment::ROLE_KOORDINATOR => 'Koordinator', ProkerAssignment::ROLE_MEMBER => 'Anggota'];
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
@endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-[22px] font-semibold leading-tight">Dashboard</h1>
        <p class="mt-0.5 text-muted">Tiket, to-do, dan proker yang menyangkut kamu.</p>
    </div>

    <section class="rounded-xl border border-line p-5">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-base font-semibold">Request tiket divisi saya</h2>
            @if ($me['role'] === 'koor')
                <a href="{{ route('request.index') }}" class="text-[13px] font-medium text-accent hover:underline">Buka request divisi →</a>
            @endif
        </div>
        <ul class="mt-3">
            @forelse ($requests as $r)
                <li class="flex flex-col gap-1 py-3 {{ $loop->first ? '' : 'border-t border-line' }}">
                    <p class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{ $r->title }}</span>
                        {{-- A Ketupel or HOD Proker also sees requests between other divisions: neither incoming nor outgoing. --}}
                        @if ($divisionIds->contains($r->to_proker_division_id))
                            <span class="rounded-full bg-black/5 px-2 py-0.5 text-[13px]">Masuk</span>
                        @elseif ($divisionIds->contains($r->from_proker_division_id))
                            <span class="rounded-full bg-black/5 px-2 py-0.5 text-[13px]">Keluar</span>
                        @endif
                        <span class="rounded-full px-2 py-0.5 text-[13px] {{ $pill[$r->status] ?? 'bg-black/5 text-muted' }}">{{ $r->status }}</span>
                    </p>
                    <p class="text-[13px] text-muted">{{ $r->proker->name }} · {{ $r->fromDivision->name }} → {{ $r->toDivision->name }} · tenggat {{ $r->due_on->translatedFormat('d M Y') }}</p>
                    @if ($r->note)
                        <p class="text-[13px]">{{ $r->note }}</p>
                    @endif
                </li>
            @empty
                <li class="text-[13px] text-muted">Belum ada request untuk divisimu.</li>
            @endforelse
        </ul>
    </section>

    <section class="rounded-xl border border-line p-5">
        <h2 class="text-base font-semibold">Rapat</h2>
        <ul class="mt-3">
            @forelse ($meetings as $m)
                <li class="py-3 {{ $loop->first ? '' : 'border-t border-line' }}">
                    <p class="font-medium">
                        {{ match ($m->scope) {
                            ProkerMeeting::SCOPE_PLENO => 'Rapat besar (pleno)',
                            ProkerMeeting::SCOPE_KOOR => 'Rapat koordinator',
                            default => 'Rapat divisi '.$m->prokerDivision?->name,
                        } }}
                    </p>
                    <p class="text-[13px] text-muted">{{ $m->proker->name }} · setiap {{ $days[$m->weekday] }} · {{ substr($m->starts_at, 0, 5) }} · {{ $m->place ?: 'Tempat belum diisi' }}</p>
                </li>
            @empty
                <li class="text-[13px] text-muted">Belum ada rapat untukmu.</li>
            @endforelse
        </ul>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-line p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-base font-semibold">To-do</h2>
                <a href="{{ route('tasks.index') }}" class="text-[13px] font-medium text-accent hover:underline">Semua to-do →</a>
            </div>
            <ul class="mt-3">
                @forelse ($tasks as $task)
                    <li class="py-3 {{ $loop->first ? '' : 'border-t border-line' }}">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ $task->title }}</span>
                            @if ($task->from_hod)
                                <span class="rounded-full bg-[#fbf0dc] px-2 py-0.5 text-[13px] text-warn">Tambahan dari HOD</span>
                            @endif
                        </p>
                        <p class="text-[13px] text-muted">{{ $task->proker?->name }} · {{ $task->prokerDivision?->name ?? 'Umum' }} · {{ Task::STATUSES[$task->status] ?? $task->status }} · {{ $task->due_on ? 'tenggat '.$task->due_on->translatedFormat('d M Y') : 'tanpa tenggat' }}</p>
                    </li>
                @empty
                    <li class="text-[13px] text-muted">Tidak ada to-do yang belum selesai.</li>
                @endforelse
            </ul>
        </section>

        <div class="flex min-w-0 flex-col gap-6">
            <section class="rounded-xl border border-line p-5">
                <h2 class="text-base font-semibold">Proker saya</h2>
                <ul class="mt-3">
                    @forelse ($assignments as $a)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3 {{ $loop->first ? '' : 'border-t border-line' }}">
                            <div>
                                <a href="{{ route('proker.show', $a->proker) }}" class="font-medium text-accent hover:underline">{{ $a->proker->name }}</a>
                                <p class="text-[13px] text-muted">{{ trim(($roles[$a->role] ?? ucfirst($a->role)).' '.$a->prokerDivision?->name) }}</p>
                            </div>
                            <span class="rounded-full px-2 py-0.5 text-[13px] {{ $a->proker->status->pillClass() }}">{{ $a->proker->status->label() }}</span>
                        </li>
                    @empty
                        <li class="text-[13px] text-muted">Kamu belum ditugaskan di proker mana pun.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-xl border border-line p-5">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-base font-semibold">Timeline terdekat</h2>
                    <a href="{{ route('timeline.index') }}" class="text-[13px] font-medium text-accent hover:underline">Lihat timeline →</a>
                </div>
                <ul class="mt-3">
                    @forelse ($timeline as $item)
                        <li class="py-3 {{ $loop->first ? '' : 'border-t border-line' }}">
                            <p class="font-medium">{{ $item->title }}</p>
                            <p class="text-[13px] tabular-nums text-muted">{{ $item->starts_on->translatedFormat('d M Y') }}{{ $item->ends_on && ! $item->ends_on->equalTo($item->starts_on) ? ' – '.$item->ends_on->translatedFormat('d M Y') : '' }}</p>
                        </li>
                    @empty
                        <li class="text-[13px] text-muted">Belum ada agenda yang akan datang.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</div>
@endsection
