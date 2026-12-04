@extends('layouts.app')
@section('title', $programName.' — Himpun')

@php use App\Models\Intern; @endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-[22px] font-semibold leading-tight">{{ $programName }}</h1>
        <p class="mt-0.5 text-muted">Program magang {{ $term->organisation->name }} · periode {{ $term->name }}</p>
    </div>
    <x-flash />

    <form method="POST" action="{{ route('internship.rename') }}" class="flex flex-wrap items-end gap-2 rounded-xl border border-line p-5">
        @csrf
        @method('PATCH')
        <label class="min-w-0 flex-1">
            <span class="block text-[13px] text-muted">Nama program (kosongkan untuk "Internship")</span>
            <input type="text" name="internship_name" maxlength="40" value="{{ $term->organisation->internship_name }}" placeholder="mis. Pulse" class="field mt-1">
        </label>
        <button type="submit" class="h-9 rounded-lg border border-line px-4 text-[13px] font-medium hover:bg-black/5">Simpan nama</button>
    </form>

    <section class="rounded-xl border border-line p-5 text-[13px]">
        <h2 class="text-base font-semibold">Peserta ({{ $interns->count() }})</h2>
        <ul class="mt-2">
            @forelse ($interns as $intern)
                <li class="border-b border-line/60 py-3">
                    <p class="font-medium">{{ $intern->membership->user->name }} <span class="font-normal text-muted">· angkatan {{ $intern->cohort }} · {{ $intern->membership->division?->name ?? 'HOD' }}</span></p>
                    <form method="POST" action="{{ route('internship.update', $intern) }}" class="mt-2 flex flex-wrap items-end gap-2">
                        @csrf
                        @method('PATCH')
                        <label class="min-w-0 flex-1">
                            <span class="block text-muted">Mentor</span>
                            <select name="mentor_membership_id" class="field mt-1">
                                <option value="">Belum ada</option>
                                @foreach ($members as $m)
                                    <option value="{{ $m->id }}" @selected($intern->mentor_membership_id === $m->id)>{{ $m->user->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="w-24">
                            <span class="block text-muted">Skor</span>
                            <input type="number" name="score" min="0" max="100" value="{{ $intern->score }}" class="field mt-1">
                        </label>
                        <label class="w-32">
                            <span class="block text-muted">Status</span>
                            <select name="status" class="field mt-1">
                                @foreach (Intern::STATUSES as $value => $label)
                                    <option value="{{ $value }}" @selected($intern->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="h-9 rounded-lg border border-line px-3 hover:bg-black/5">Simpan</button>
                    </form>
                </li>
            @empty
                <li class="py-2 text-muted">Belum ada peserta di periode ini.</li>
            @endforelse
        </ul>
    </section>

    <form method="POST" action="{{ route('internship.store') }}" x-data="{ baru: {{ old('email') ? 'true' : 'false' }} }" class="grid gap-3 rounded-xl border border-line p-5 sm:grid-cols-2">
        @csrf
        <h2 class="text-base font-semibold sm:col-span-2">Tambah peserta</h2>
        <label class="flex items-center gap-2 text-[13px] sm:col-span-2">
            <input type="checkbox" x-model="baru" class="size-4 accent-accent"> Orang baru (belum punya akun)
        </label>
        <label class="block sm:col-span-2" x-show="!baru">
            <span class="block text-[13px] text-muted">Anggota periode ini</span>
            <select name="membership_id" :disabled="baru" class="field mt-1">
                @foreach ($members as $m)
                    <option value="{{ $m->id }}">{{ $m->user->name }} · {{ $m->division?->name ?? 'HOD' }}</option>
                @endforeach
            </select>
        </label>
        <template x-if="baru">
            <div class="grid gap-3 sm:col-span-2 sm:grid-cols-2">
                <label class="block"><span class="block text-[13px] text-muted">Nama</span><input type="text" name="name" required value="{{ old('name') }}" class="field mt-1"></label>
                <label class="block"><span class="block text-[13px] text-muted">NIM</span><input type="text" name="nim" required value="{{ old('nim') }}" class="field mt-1"></label>
                <label class="block"><span class="block text-[13px] text-muted">Email</span><input type="email" name="email" required value="{{ old('email') }}" class="field mt-1"></label>
                <label class="block">
                    <span class="block text-[13px] text-muted">Divisi</span>
                    <select name="division_id" required class="field mt-1">
                        @foreach ($divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </template>
        <label class="block"><span class="block text-[13px] text-muted">Angkatan</span><input type="text" name="cohort" required maxlength="40" value="{{ old('cohort') }}" placeholder="mis. 5" class="field mt-1"></label>
        <label class="block">
            <span class="block text-[13px] text-muted">Mentor (opsional)</span>
            <select name="mentor_membership_id" class="field mt-1">
                <option value="">Belum ada</option>
                @foreach ($members as $m)
                    <option value="{{ $m->id }}">{{ $m->user->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="text-right sm:col-span-2">
            <button type="submit" class="h-9 rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Tambah peserta</button>
        </div>
    </form>
</div>
@endsection
