@extends('layouts.app')
@section('title', $proker->name.' — Himpun')

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <a href="{{ route('proker.index') }}" class="text-[13px] text-muted hover:text-ink">← Proker</a>
        <h1 class="mt-1 text-[22px] font-semibold leading-tight">{{ $proker->name }}</h1>
        <p class="mt-0.5 text-muted">Proker ini sudah selesai dan diarsipkan. Hanya HOD yang bisa melihat isi lengkapnya.</p>
    </div>

    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-line bg-line lg:grid-cols-5">
        @foreach ([
            'Periode' => $proker->term->name,
            'Tanggal' => $proker->starts_on?->translatedFormat('d M Y') ?? 'Belum ditentukan',
            'Tempat' => $proker->location ?: 'Belum diisi',
            'Status' => $proker->status->label(),
            'Peran kamu' => $role,
        ] as $label => $value)
            <div class="bg-white p-4">
                <dt class="text-muted">{{ $label }}</dt>
                <dd class="mt-1">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($division)
        <section class="rounded-xl border border-line p-5">
            <h2 class="text-base font-semibold">Divisi {{ $division->name }}</h2>
            <p class="mt-0.5 text-[13px] text-muted">
                {{ $division->assignments_count }} orang · jobdesc selesai {{ $division->jobdescs->where('done', true)->count() }} dari {{ $division->jobdescs->count() }}
                · to-do selesai {{ $tasks->filter(fn ($s) => $s === 'done')->count() }} dari {{ $tasks->count() }}
            </p>
            <ul class="mt-2">
                @forelse ($division->jobdescs as $job)
                    <li class="border-b border-line/60 py-2">{{ $job->title }} <span class="text-[13px] {{ $job->done ? 'text-good' : 'text-muted' }}">· {{ $job->done ? 'Selesai' : 'Belum selesai' }}</span></li>
                @empty
                    <li class="py-2 text-[13px] text-muted">Belum ada jobdesc.</li>
                @endforelse
            </ul>
        </section>
    @else
        <p class="rounded-xl border border-line p-5 text-muted">Kamu tidak memegang divisi di proker ini.</p>
    @endif
</div>
@endsection
