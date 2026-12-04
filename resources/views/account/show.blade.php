@extends('layouts.app')
@section('title', 'Akun saya — Himpun')

@php use App\Models\Intern; @endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-[22px] font-semibold leading-tight">Akun saya</h1>
        <p class="mt-0.5 text-muted">Detail akun dan riwayatmu. Hanya kamu yang melihat halaman ini.</p>
    </div>

    <dl class="grid gap-px overflow-hidden rounded-xl border border-line bg-line sm:grid-cols-2">
        @foreach (['Nama' => $user->name, 'Email' => $user->email, 'NIM' => $user->nim ?? '–', 'Telepon' => $user->phone ?? '–', 'Peran' => $me['label']] as $label => $value)
            <div class="bg-white p-4">
                <dt class="text-muted">{{ $label }}</dt>
                <dd class="mt-1 break-words">{{ $value }}</dd>
            </div>
        @endforeach
        <div class="bg-white p-4">
            <dt class="text-muted">Dosen Pembina untuk</dt>
            <dd class="mt-1">{{ $advised->pluck('name')->implode(', ') ?: '–' }}</dd>
        </div>
    </dl>

    <section class="rounded-xl border border-line p-5">
        <h2 class="text-base font-semibold">Keanggotaan</h2>
        <ul class="mt-2 text-[13px]">
            @forelse ($memberships as $m)
                <li class="border-b border-line/60 py-2">{{ $m->term->name }} · {{ $m->organisation->name }} · {{ $m->division?->name ?? 'HOD' }} · {{ $m->jobdesc?->title ?? '–' }}</li>
            @empty
                <li class="py-2 text-muted">Belum ada keanggotaan.</li>
            @endforelse
        </ul>
    </section>

    <section class="rounded-xl border border-line p-5">
        <h2 class="text-base font-semibold">Proker saya</h2>
        <ul class="mt-2 text-[13px]">
            @forelse ($prokers as $row)
                <li class="flex flex-wrap items-center gap-2 border-b border-line/60 py-2">
                    <a href="{{ route('proker.show', $row['proker']->id) }}" class="font-medium text-accent hover:underline">{{ $row['proker']->name }}</a>
                    <span class="rounded-full px-2 py-0.5 {{ $row['proker']->status->pillClass() }}">{{ $row['proker']->status->label() }}</span>
                    <span class="text-muted">{{ $row['role'] }}</span>
                </li>
            @empty
                <li class="py-2 text-muted">Belum ada penugasan proker.</li>
            @endforelse
        </ul>
    </section>

    @if ($internships->isNotEmpty() || $mentees->isNotEmpty())
        <section class="rounded-xl border border-line p-5 text-[13px]">
            <h2 class="text-base font-semibold">{{ $memberships->first()?->organisation->internshipName() ?? 'Internship' }}</h2>
            @foreach ($internships as $intern)
                <p class="mt-2">Peserta angkatan {{ $intern->cohort }} · Mentor: {{ $intern->mentor?->user?->name ?? 'belum ada' }} · {{ Intern::STATUSES[$intern->status] ?? $intern->status }} · Skor: {{ $intern->score ?? '–' }}</p>
            @endforeach
            @foreach ($mentees as $intern)
                <p class="mt-2">Mentor untuk {{ $intern->membership->user->name }} · angkatan {{ $intern->cohort }} · {{ Intern::STATUSES[$intern->status] ?? $intern->status }}</p>
            @endforeach
        </section>
    @endif
</div>
@endsection
