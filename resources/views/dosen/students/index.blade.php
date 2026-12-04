@extends('layouts.app')
@section('title', 'Daftar Mahasiswa — Dosen Pembina — Himpun')

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">

    <div>
        <h1 class="text-[22px] font-semibold leading-tight">Dosen Pembina</h1>
        <p class="mt-0.5 text-muted">Periode, divisi, dan mahasiswa · {{ $org->name }}</p>
    </div>

    @include('dosen._tabs', ['active' => 'mahasiswa'])

    @if (session('success'))
        <div class="rounded-xl border border-line bg-[#e6f4ec] px-4 py-3 text-[13px] text-good">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-line bg-[#fff2f2] px-4 py-3 text-[13px] text-red-700">{{ $errors->first() }}</div>
    @endif

    <section class="rounded-xl border border-line p-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold">Semua mahasiswa</h2>
                <p class="mt-0.5 text-[13px] text-muted">{{ $students->count() }} mahasiswa dari semua periode.</p>
            </div>
            <form method="GET" action="{{ route('dosen.mahasiswa.index') }}" class="flex items-end gap-2">
                <div>
                    <label for="student-search" class="block text-[13px] text-muted">Cari nama, NIM, atau email</label>
                    <input id="student-search" type="search" name="q" value="{{ $q }}" class="mt-1 h-9 w-64 rounded-lg border border-line px-3 text-sm">
                </div>
                <button type="submit" class="h-9 rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Cari</button>
            </form>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-[13px]">
                <thead class="text-muted">
                    <tr class="border-b border-line">
                        <th class="py-2 pr-3 font-medium">Nama</th>
                        <th class="py-2 pr-3 font-medium">NIM</th>
                        <th class="py-2 pr-3 font-medium">Periode</th>
                        <th class="py-2 pr-3 font-medium">Status akun</th>
                        <th class="py-2 font-medium"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr class="border-b border-line/60 align-top">
                            <td class="py-2 pr-3">
                                <p class="font-medium">{{ $student->name }}</p>
                                <p class="text-muted">{{ $student->email }}</p>
                            </td>
                            <td class="py-2 pr-3">{{ $student->nim ?? '–' }}</td>
                            <td class="py-2 pr-3">{{ $student->memberships->map(fn ($m) => $m->term->name)->implode(', ') }}</td>
                            <td class="py-2 pr-3">
                                @if ($student->trashed())
                                    <span class="rounded-full bg-black/5 px-2 py-0.5 text-muted">Dinonaktifkan</span>
                                @elseif ($student->activated_at === null)
                                    <span class="rounded-full bg-[#fbf0dc] px-2 py-0.5 text-warn">Belum aktivasi</span>
                                @else
                                    <span class="rounded-full bg-[#e6f4ec] px-2 py-0.5 text-good">Aktif</span>
                                @endif
                            </td>
                            <td class="py-2 text-right">
                                <a href="{{ route('dosen.mahasiswa.show', $student) }}" class="h-8 inline-flex items-center rounded-lg border border-line px-3 hover:bg-black/5">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-2 text-muted">{{ $q !== '' ? 'Tidak ada mahasiswa yang cocok dengan pencarian.' : 'Belum ada mahasiswa di organisasi ini.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
