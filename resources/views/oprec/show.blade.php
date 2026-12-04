@extends('layouts.app')
@section('title', $vacancy->title.' — Oprec — Himpun')

@php use App\Models\OprecApplicant; @endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <a href="{{ route('oprec.index') }}" class="text-[13px] text-muted hover:text-ink">← Oprec</a>
        <h1 class="mt-1 text-[22px] font-semibold leading-tight">{{ $vacancy->title }}</h1>
        <p class="mt-0.5 text-muted">{{ $vacancy->proker->name }} · {{ $vacancy->prokerDivision?->name ?? '–' }} · {{ $vacancy->applicants->where('status', 'accepted')->count() }} dari {{ $vacancy->quota }} terisi</p>
    </div>
    <x-flash />

    <section class="rounded-xl border border-line p-5 text-[13px]">
        <h2 class="text-base font-semibold">Pelamar</h2>
        <ul class="mt-2">
            @forelse ($vacancy->applicants as $applicant)
                <li class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 py-3">
                    <div>
                        <p class="font-medium">{{ $applicant->user->name }} <span class="font-normal text-muted">· {{ $applicant->user->nim ?? 'tanpa NIM' }}</span></p>
                        @if ($applicant->notes)
                            <p class="text-muted">{{ $applicant->notes }}</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('oprec.decide', [$vacancy, $applicant]) }}" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" aria-label="Status {{ $applicant->user->name }}" class="h-9 rounded-lg border border-line px-2">
                            @foreach (OprecApplicant::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected($applicant->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="h-9 rounded-lg border border-line px-3 hover:bg-black/5">Simpan</button>
                    </form>
                </li>
            @empty
                <li class="py-2 text-muted">Belum ada pelamar.</li>
            @endforelse
        </ul>
        <p class="mt-2 text-muted">Memilih "Diterima" langsung memasukkan pelamar sebagai anggota divisi.</p>
    </section>

    <form method="POST" action="{{ route('oprec.member', $vacancy) }}" class="flex flex-wrap items-end gap-2 rounded-xl border border-line p-5">
        @csrf
        <label class="min-w-0 flex-1">
            <span class="block text-[13px] text-muted">Tambah anggota langsung (tanpa melamar)</span>
            <select name="membership_id" required class="field mt-1">
                @forelse ($candidates as $m)
                    <option value="{{ $m->id }}">{{ $m->user->name }} · {{ $m->division?->name ?? 'HOD' }}</option>
                @empty
                    <option value="">Semua anggota sudah ada di proker ini</option>
                @endforelse
            </select>
        </label>
        <button type="submit" class="h-9 rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Tambah ke panitia</button>
    </form>

    <form method="POST" action="{{ route('oprec.update', $vacancy) }}" class="grid gap-3 rounded-xl border border-line p-5 sm:grid-cols-2">
        @csrf
        @method('PATCH')
        <h2 class="text-base font-semibold sm:col-span-2">Pengaturan lowongan</h2>
        @include('oprec._vacancy', ['vacancy' => $vacancy])
        <div class="text-right sm:col-span-2">
            <button type="submit" class="h-9 rounded-lg border border-line px-4 text-[13px] font-medium hover:bg-black/5">Simpan lowongan</button>
        </div>
    </form>
</div>
@endsection
