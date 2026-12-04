@extends('layouts.app')
@section('title', 'Oprec — Himpun')

@php use App\Models\OprecApplicant; use App\Models\OprecVacancy; @endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-[22px] font-semibold leading-tight">Oprec</h1>
        <p class="mt-0.5 text-muted">{{ $canCreate ? 'Buka lowongan panitia dan kelola pelamar.' : 'Lowongan panitia yang bisa kamu lamar.' }}</p>
    </div>
    <x-flash />

    @forelse ($vacancies as $vacancy)
        @php $mine = $vacancy->applicants->firstWhere('user_id', auth()->id()); @endphp
        <section class="rounded-xl border border-line p-5 text-[13px]">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold">{{ $vacancy->title }}</h2>
                    <p class="text-muted">{{ $vacancy->proker->name }} · {{ $vacancy->prokerDivision?->name ?? '–' }} · kuota {{ $vacancy->quota }} · {{ $vacancy->closes_at ? 'tutup '.$vacancy->closes_at->translatedFormat('d M Y') : 'tanpa batas waktu' }}</p>
                    @if ($vacancy->requirements)
                        <p class="mt-1">{{ $vacancy->requirements }}</p>
                    @endif
                </div>
                @if ($canManage($vacancy->proker_id))
                    <a href="{{ route('oprec.show', $vacancy) }}" class="inline-flex h-8 items-center rounded-lg border border-line px-3 hover:bg-black/5">{{ OprecVacancy::STATUSES[$vacancy->status] ?? $vacancy->status }} · {{ $vacancy->applicants->count() }} pelamar · Kelola</a>
                @endif
            </div>
            @if ($mine)
                <p class="mt-3 font-medium">Lamaranmu: {{ OprecApplicant::STATUSES[$mine->status] ?? $mine->status }}</p>
            @elseif (! $isHod && ! $canManage($vacancy->proker_id) && $vacancy->acceptsApplications())
                <form method="POST" action="{{ route('oprec.apply', $vacancy) }}" class="mt-3 flex flex-wrap items-end gap-2">
                    @csrf
                    <label class="min-w-0 flex-1">
                        <span class="block text-muted">Motivasi (opsional)</span>
                        <input type="text" name="notes" maxlength="500" class="field mt-1">
                    </label>
                    <button type="submit" class="h-9 rounded-lg bg-accent px-4 font-medium text-white">Lamar</button>
                </form>
            @endif
        </section>
    @empty
        <p class="rounded-xl border border-line p-5 text-muted">Belum ada lowongan.</p>
    @endforelse

    @if ($canCreate)
        @if ($divisions->isEmpty())
            <p class="text-[13px] text-muted">Buat proker dengan divisi dulu sebelum membuka lowongan.</p>
        @else
            <form method="POST" action="{{ route('oprec.store') }}" class="grid gap-3 rounded-xl border border-line p-5 sm:grid-cols-2">
                @csrf
                <h2 class="text-base font-semibold sm:col-span-2">Buka lowongan baru</h2>
                <label class="block sm:col-span-2">
                    <span class="block text-[13px] text-muted">Proker dan divisi</span>
                    <select name="proker_division_id" required class="field mt-1">
                        @foreach ($divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->proker->name }} · {{ $division->name }}</option>
                        @endforeach
                    </select>
                </label>
                @include('oprec._vacancy', ['vacancy' => null])
                <div class="text-right sm:col-span-2">
                    <button type="submit" class="h-9 rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Buat lowongan</button>
                </div>
            </form>
        @endif
    @endif
</div>
@endsection
