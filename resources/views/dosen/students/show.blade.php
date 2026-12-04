@extends('layouts.app')
@section('title', $user->name.' — Daftar Mahasiswa — Himpun')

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

    <div>
        <a href="{{ route('dosen.mahasiswa.index') }}" class="text-[13px] text-muted hover:underline">&larr; Kembali ke daftar mahasiswa</a>
    </div>

    <section class="rounded-xl border border-line p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold">{{ $user->name }}</h2>
                <p class="mt-0.5 text-[13px] text-muted">NIM {{ $user->nim ?? '–' }} · {{ $user->email }}</p>
                @if ($user->trashed())
                    <p class="mt-2"><span class="rounded-full bg-black/5 px-2 py-0.5 text-[12px] text-muted">Dinonaktifkan</span></p>
                @endif
            </div>

            @unless ($user->trashed())
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('dosen.mahasiswa.reset-password', $user) }}" onsubmit="return confirm('Reset kata sandi mahasiswa ini? Ia harus mengaktivasi ulang akunnya lewat /register, dan semua sesi login-nya diakhiri.')">
                        @csrf
                        <button type="submit" class="h-9 rounded-lg border border-line px-3 text-[13px] hover:bg-black/5">Reset kata sandi</button>
                    </form>
                    <form method="POST" action="{{ route('dosen.mahasiswa.destroy', $user) }}" onsubmit="return confirm('Hapus mahasiswa ini? Akun tanpa riwayat dihapus permanen. Akun dengan riwayat hanya dinonaktifkan dan riwayatnya tetap tersimpan.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="h-9 rounded-lg border border-red-300 px-3 text-[13px] text-red-700 hover:bg-red-50">Hapus mahasiswa</button>
                    </form>
                </div>
            @endunless
        </div>
    </section>

    <section class="rounded-xl border border-line p-5">
        <h3 class="text-base font-semibold">Keanggotaan per periode</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-left text-[13px]">
                <thead class="text-muted">
                    <tr class="border-b border-line">
                        <th class="py-2 pr-3 font-medium">Periode</th>
                        <th class="py-2 pr-3 font-medium">Divisi</th>
                        <th class="py-2 pr-3 font-medium">Jabatan</th>
                        <th class="py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($memberships as $m)
                        <tr class="border-b border-line/60">
                            <td class="py-2 pr-3 font-medium">{{ $m->term->name }}</td>
                            <td class="py-2 pr-3">{{ $m->division?->name ?? 'HOD' }}</td>
                            <td class="py-2 pr-3">{{ $m->jobdesc?->title ?? '–' }}</td>
                            <td class="py-2">{{ $m->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-2 text-muted">Belum ada keanggotaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <div class="rounded-xl border border-line p-5">
            <h3 class="text-base font-semibold">Proker berjalan</h3>
            <ul class="mt-3 space-y-2 text-[13px]">
                @forelse ($active as $item)
                    <li class="flex justify-between gap-3 rounded-lg bg-frame/60 px-3 py-2">
                        <span class="font-medium">{{ $item->proker->name }}</span>
                        <span class="text-muted">{{ $item->proker->status->label() }} · {{ $item->role }}</span>
                    </li>
                @empty
                    <li class="text-muted">Tidak ada proker berjalan.</li>
                @endforelse
            </ul>
        </div>

        <div class="rounded-xl border border-line p-5">
            <h3 class="text-base font-semibold">Proker selesai</h3>
            <ul class="mt-3 space-y-2 text-[13px]">
                @forelse ($past as $item)
                    <li class="flex justify-between gap-3 rounded-lg bg-frame/60 px-3 py-2">
                        <span class="font-medium">{{ $item->proker->name }}</span>
                        <span class="text-muted">{{ $item->proker->status->label() }} · {{ $item->role }}</span>
                    </li>
                @empty
                    <li class="text-muted">Belum ada proker selesai.</li>
                @endforelse
            </ul>
        </div>
    </section>
</div>
@endsection
