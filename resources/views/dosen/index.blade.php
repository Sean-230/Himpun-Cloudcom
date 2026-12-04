@extends('layouts.app')
@section('title', 'Periode — Dosen Pembina — Himpun')

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">

    <div>
        <h1 class="text-[22px] font-semibold leading-tight">Dosen Pembina</h1>
        <p class="mt-0.5 text-muted">Periode, divisi, dan mahasiswa · {{ $org->name }}</p>
    </div>

    @include('dosen._tabs', ['active' => 'periode'])

    @if (session('success'))
        <div class="rounded-xl border border-line bg-[#e6f4ec] px-4 py-3 text-[13px] text-good">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-line bg-[#fff2f2] px-4 py-3 text-[13px] text-red-700">{{ $errors->first() }}</div>
    @endif

    {{-- Periode list --}}
    <section class="rounded-xl border border-line p-5">
        <h2 class="text-base font-semibold">Daftar periode</h2>
        @if ($terms->isEmpty())
            <p class="mt-2 text-[13px] text-muted">Belum ada periode. Buat periode pertama di bawah.</p>
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="text-muted">
                        <tr class="border-b border-line">
                            <th class="py-2 pr-3 font-medium">Periode</th>
                            <th class="py-2 pr-3 font-medium">Mulai</th>
                            <th class="py-2 pr-3 font-medium">Selesai</th>
                            <th class="py-2 pr-3 font-medium">Status</th>
                            <th class="py-2 font-medium"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($terms as $term)
                            <tr class="border-b border-line/60">
                                <td class="py-2 pr-3 font-medium">{{ $term->name }}</td>
                                <td class="py-2 pr-3">{{ $term->starts_on->translatedFormat('d M Y') }}</td>
                                <td class="py-2 pr-3">{{ $term->ends_on->translatedFormat('d M Y') }}</td>
                                <td class="py-2 pr-3">
                                    @if ($term->is_active)
                                        <span class="rounded-full bg-[#e6f4ec] px-2 py-0.5 text-good">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-black/5 px-2 py-0.5 text-muted">Tidak aktif</span>
                                    @endif
                                </td>
                                <td class="py-2 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('dosen.periode.show', $term) }}" class="h-8 inline-flex items-center rounded-lg border border-line px-3 hover:bg-black/5">Detail</a>
                                        <a href="{{ route('dosen.index', ['periode' => $term->id]) }}" class="h-8 inline-flex items-center rounded-lg border border-line px-3 hover:bg-black/5">Kelola</a>
                                        @unless ($term->is_active)
                                            <form method="POST" action="{{ route('dosen.periode.activate', $term) }}">
                                                @csrf
                                                <button type="submit" class="h-8 rounded-lg bg-accent px-3 text-white">Jadikan aktif</button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Create period --}}
        <form method="POST" action="{{ route('dosen.periode.store') }}" class="mt-5 grid grid-cols-1 gap-3 rounded-lg bg-frame/60 p-4 md:grid-cols-5">
            @csrf
            <h3 class="text-[13px] font-semibold md:col-span-5">Buat periode baru</h3>
            <div>
                <label for="periode-name" class="block text-[13px] text-muted">Nama periode</label>
                <input id="periode-name" type="text" name="name" required placeholder="Contoh: 26/27" value="{{ old('name') }}" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
            </div>
            <div>
                <label for="periode-starts" class="block text-[13px] text-muted">Tanggal mulai</label>
                <input id="periode-starts" type="date" name="starts_on" required value="{{ old('starts_on') }}" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
            </div>
            <div>
                <label for="periode-ends" class="block text-[13px] text-muted">Tanggal selesai</label>
                <input id="periode-ends" type="date" name="ends_on" required value="{{ old('ends_on') }}" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
            </div>
            <div>
                <label for="periode-copy" class="block text-[13px] text-muted">Salin divisi dan jabatan dari (opsional)</label>
                <select id="periode-copy" name="copy_from" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                    <option value="">Tidak disalin</option>
                    @foreach ($terms as $term)
                        <option value="{{ $term->id }}">{{ $term->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="h-9 w-full rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Buat periode</button>
            </div>
            <p class="text-[13px] text-muted md:col-span-5">Periode baru otomatis punya 6 jabatan HOD (President, Vice President, Bendahara, Asisten Bendahara, Secretary, Asisten Secretary).</p>
        </form>
    </section>

    @if ($selected)
        <h2 class="text-lg font-semibold">Periode {{ $selected->name }}</h2>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            {{-- Divisions --}}
            <section class="rounded-xl border border-line p-5">
                <h3 class="text-base font-semibold">Divisi</h3>
                <p class="mt-0.5 text-[13px] text-muted">Divisi hanya berlaku untuk periode ini.</p>

                <ul class="mt-3 space-y-3">
                    @forelse ($divisions as $division)
                        <li class="rounded-lg bg-frame/60 p-3">
                            <form method="POST" action="{{ route('dosen.divisi.update', [$selected, $division]) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                @method('PATCH')
                                <div class="min-w-0 flex-1">
                                    <label for="division-{{ $division->id }}" class="block text-[13px] text-muted">Nama divisi ({{ $division->memberships_count }} anggota)</label>
                                    <input id="division-{{ $division->id }}" type="text" name="name" required value="{{ $division->name }}" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                                </div>
                                <button type="submit" class="h-9 rounded-lg border border-line px-3 text-[13px] hover:bg-black/5">Simpan nama</button>
                            </form>
                            <form method="POST" action="{{ route('dosen.divisi.destroy', [$selected, $division]) }}" class="mt-2 text-right" onsubmit="return confirm('Hapus divisi ini? Jobdesc divisinya ikut dihapus.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[13px] text-red-700 hover:underline">Hapus divisi</button>
                            </form>
                        </li>
                    @empty
                        <li class="py-2 text-[13px] text-muted">Belum ada divisi di periode ini.</li>
                    @endforelse
                </ul>

                <form method="POST" action="{{ route('dosen.divisi.store', $selected) }}" class="mt-4 flex flex-wrap items-end gap-2">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <label for="new-division" class="block text-[13px] text-muted">Divisi baru</label>
                        <input id="new-division" type="text" name="name" required placeholder="Contoh: Marketing" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                    </div>
                    <button type="submit" class="h-9 rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Tambah divisi</button>
                </form>

                <div class="mt-5 border-t border-line pt-3">
                    <h4 class="text-[13px] font-semibold">Jabatan dan level</h4>
                    <p class="mt-0.5 text-[13px] text-muted">Level menentukan hak akses orang yang memegang jabatan itu.</p>

                    @foreach ($jobdescs->groupBy(fn ($job) => $job->division?->name ?? 'Tanpa divisi') as $group => $jobs)
                        <h5 class="mt-3 text-[13px] text-muted">{{ $group }}</h5>
                        @foreach ($jobs as $job)
                            <form method="POST" action="{{ route('dosen.jabatan.update', [$selected, $job]) }}" class="mt-1.5 flex gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="title" required maxlength="100" value="{{ $job->title }}" aria-label="Nama jabatan {{ $job->title }}" class="h-9 min-w-0 flex-1 rounded-lg border border-line px-3 text-sm">
                                <select name="level" aria-label="Level {{ $job->title }}" class="h-9 rounded-lg border border-line px-2 text-sm">
                                    @foreach (\App\Models\Jobdesc::LEVELS as $level => $label)
                                        <option value="{{ $level }}" @selected($job->level === $level)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="h-9 rounded-lg border border-line px-3 text-[13px] hover:bg-black/5">Simpan</button>
                            </form>
                        @endforeach
                    @endforeach

                    <form method="POST" action="{{ route('dosen.jabatan.store', $selected) }}" class="mt-4 grid grid-cols-1 gap-3 rounded-lg bg-frame/60 p-3 sm:grid-cols-2">
                        @csrf
                        <div class="sm:col-span-2">
                            <label for="job-title" class="block text-[13px] text-muted">Jabatan baru</label>
                            <input id="job-title" type="text" name="title" required maxlength="100" placeholder="Contoh: Treasurer" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                        </div>
                        <div>
                            <label for="job-division" class="block text-[13px] text-muted">Divisi</label>
                            <select id="job-division" name="division_id" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                                <option value="">Tanpa divisi</option>
                                @foreach ($divisions as $division)
                                    <option value="{{ $division->id }}">{{ $division->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="job-level" class="block text-[13px] text-muted">Level</label>
                            <select id="job-level" name="level" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                                @foreach (\App\Models\Jobdesc::LEVELS as $level => $label)
                                    <option value="{{ $level }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="text-right sm:col-span-2">
                            <button type="submit" class="h-9 rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Tambah jabatan</button>
                        </div>
                    </form>
                </div>
            </section>

            {{-- Students --}}
            <section class="rounded-xl border border-line p-5">
                <h3 class="text-base font-semibold">Mahasiswa</h3>
                <p class="mt-0.5 text-[13px] text-muted">{{ $memberships->count() }} anggota di periode ini.</p>

                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-[13px]">
                        <thead class="text-muted">
                            <tr class="border-b border-line">
                                <th class="py-2 pr-3 font-medium">Nama</th>
                                <th class="py-2 pr-3 font-medium">NIM</th>
                                <th class="py-2 pr-3 font-medium">Divisi · Jabatan</th>
                                <th class="py-2 font-medium"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($memberships as $m)
                                <tr class="border-b border-line/60 align-top">
                                    <td class="py-2 pr-3">
                                        <p class="font-medium">{{ $m->user->name }}</p>
                                        <p class="text-muted">{{ $m->user->email }}</p>
                                    </td>
                                    <td class="py-2 pr-3">{{ $m->user->nim ?? '–' }}</td>
                                    <td class="py-2 pr-3">{{ $m->division?->name ?? 'HOD' }} · {{ $m->jobdesc?->title ?? '–' }}</td>
                                    <td class="py-2 text-right">
                                        @if ($m->prokerAssignments_count > 0)
                                            <span class="text-[12px] text-muted">Ada penugasan proker</span>
                                        @else
                                            <form method="POST" action="{{ route('dosen.keanggotaan.destroy', [$selected, $m]) }}" onsubmit="return confirm('Lepas mahasiswa ini dari periode {{ $selected->name }}? Akunnya tetap ada.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[13px] text-red-700 hover:underline">Lepas dari periode</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-2 text-muted">Belum ada mahasiswa di periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Add new student --}}
                <form method="POST" action="{{ route('dosen.mahasiswa.store', $selected) }}" class="mt-5 grid grid-cols-1 gap-3 rounded-lg bg-frame/60 p-4 sm:grid-cols-2">
                    @csrf
                    <h4 class="text-[13px] font-semibold sm:col-span-2">Tambah mahasiswa baru</h4>
                    <div>
                        <label for="new-name" class="block text-[13px] text-muted">Nama</label>
                        <input id="new-name" type="text" name="name" required class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                    </div>
                    <div>
                        <label for="new-nim" class="block text-[13px] text-muted">NIM</label>
                        <input id="new-nim" type="text" name="nim" required value="{{ old('nim') }}" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                    </div>
                    <div>
                        <label for="new-email" class="block text-[13px] text-muted">Email</label>
                        <input id="new-email" type="email" name="email" required value="{{ old('email') }}" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                    </div>
                    <div>
                        <label for="new-division-id" class="block text-[13px] text-muted">Divisi</label>
                        <select id="new-division-id" name="division_id" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                            <option value="">HOD (tanpa divisi)</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->id }}">{{ $division->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="new-jobdesc" class="block text-[13px] text-muted">Jabatan</label>
                        <select id="new-jobdesc" name="jobdesc_id" required class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                            @foreach ($jobdescs as $job)
                                <option value="{{ $job->id }}">{{ $job->title }} · {{ $job->division?->name ?? 'HOD' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2 text-right">
                        <button type="submit" class="h-9 rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Tambah mahasiswa</button>
                    </div>
                </form>

                {{-- Carry over a returning student --}}
                <form method="POST" action="{{ route('dosen.mahasiswa.carry', $selected) }}" class="mt-5 grid grid-cols-1 gap-3 rounded-lg bg-frame/60 p-4 sm:grid-cols-2">
                    @csrf
                    <h4 class="text-[13px] font-semibold sm:col-span-2">Bawa mahasiswa dari periode lalu</h4>
                    <div class="sm:col-span-2">
                        <label for="carry-user" class="block text-[13px] text-muted">Mahasiswa</label>
                        <select id="carry-user" name="user_id" required class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                            @forelse ($carryCandidates as $candidate)
                                <option value="{{ $candidate->id }}">{{ $candidate->name }} · {{ $candidate->nim ?? 'tanpa NIM' }}</option>
                            @empty
                                <option value="">Tidak ada mahasiswa lama yang bisa dibawa</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label for="carry-division-id" class="block text-[13px] text-muted">Divisi</label>
                        <select id="carry-division-id" name="division_id" class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                            <option value="">HOD (tanpa divisi)</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->id }}">{{ $division->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="carry-jobdesc" class="block text-[13px] text-muted">Jabatan</label>
                        <select id="carry-jobdesc" name="jobdesc_id" required class="mt-1 h-9 w-full rounded-lg border border-line px-3 text-sm">
                            @foreach ($jobdescs as $job)
                                <option value="{{ $job->id }}">{{ $job->title }} · {{ $job->division?->name ?? 'HOD' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2 text-right">
                        <button type="submit" class="h-9 rounded-lg border border-line px-4 text-[13px] font-medium hover:bg-black/5">Bawa ke periode ini</button>
                    </div>
                </form>
            </section>
        </div>
    @endif
</div>
@endsection
