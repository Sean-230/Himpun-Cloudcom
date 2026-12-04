@extends('layouts.app')
@section('title', $proker->name.' — Himpun')

@php
    use App\Support\ProkerAccess;
    use Illuminate\Support\Facades\Auth;

    $pill = [
        'Berjalan' => 'bg-[#e6f4ec] text-good',
        'Pembentukan panitia' => 'bg-[#fbf0dc] text-warn',
        'LPJ' => 'bg-[#e8f0f7] text-actual',
        'Usulan' => 'bg-black/5 text-muted',
        'Selesai' => 'bg-black/5 text-muted',
    ];
@endphp

@section('content')
@include('realtime')
<div @if ($canEdit || $canMeet) data-realtime-ask @endif x-data="prokerDetail(@js($proker), { canEdit: @js($canEdit), canMeet: @js($canMeet), members: @js($members) })">
    <a href="{{ route('proker.index') }}" class="text-[13px] text-muted hover:text-ink">← Proker</a>
    <div class="flex items-start justify-between gap-3">
        <h1 class="mt-1 text-[22px] font-semibold leading-tight">{{ $proker->name }}</h1>
        <span x-show="saving" class="mt-2 shrink-0 text-[13px] text-muted">Menyimpan…</span>
        <span x-show="!saving && savedAt" x-transition class="mt-2 shrink-0 text-[13px] text-good">✓ Tersimpan</span>
    </div>
    <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-muted">
        <span class="rounded-full px-2 py-0.5 text-[13px] {{ $proker->status->pillClass() }}">{{ $proker->status->label() }}</span>
        <span>{{ $proker->type }}</span>
        <span>· {{ ProkerAccess::ketupelName($proker) ? 'PJ: '.ProkerAccess::ketupelName($proker) : 'PJ belum ditunjuk' }}</span>
        <span>· {{ ProkerAccess::hodName($proker) ? 'HOD Proker: '.ProkerAccess::hodName($proker) : 'HOD Proker belum ditunjuk' }}</span>
    </p>
    <div class="mt-3"><x-flash /></div>

    <dl class="mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-line bg-line lg:grid-cols-4">
        <div class="bg-white p-4">
            <dt class="text-muted">Hari-H</dt>
            <dd class="mt-1 text-[28px] font-normal leading-none tabular-nums"
                x-text="daysLeft > 0 ? daysLeft + ' hari' : daysLeft === 0 ? 'Hari ini' : 'Selesai'"></dd>
            <p class="mt-2 text-[13px] text-muted" x-text="fmtLong(proker.starts_on) + ' · ' + (proker.location || 'Lokasi belum diisi')"></p>
        </div>
        <div class="bg-white p-4">
            <dt class="text-muted">Jobdesc selesai</dt>
            <dd class="mt-1 text-[28px] font-normal leading-none tabular-nums" x-text="totals.done + ' dari ' + totals.total"></dd>
            <p class="mt-2 text-[13px] text-muted" x-text="totals.overdue + ' lewat tenggat'"></p>
        </div>
        <div class="bg-white p-4">
            <dt class="text-muted">Divisi</dt>
            <dd class="mt-1 text-[28px] font-normal leading-none tabular-nums" x-text="divisions.length"></dd>
            <p class="mt-2 text-[13px] text-muted" x-text="totals.koor + ' koordinator · ' + totals.anggota + ' anggota'"></p>
        </div>
        <div class="bg-white p-4">
            <dt class="text-muted">Rapat mingguan</dt>
            <dd class="mt-1 text-[28px] font-normal leading-none tabular-nums" x-text="rapat.length"></dd>
            <p class="mt-2 text-[13px] text-muted" x-text="meetings.length + ' rapat sampai Hari-H'"></p>
        </div>
    </dl>

    @if ($canEdit && filled(config('services.gemini.key')))
        <section class="mt-6 rounded-xl border border-line p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold">{{ $proker->status === \App\Enums\ProkerStatus::Selesai ? 'Rangkuman dan evaluasi AI' : 'Saran AI' }}</h2>
                <form method="POST" action="{{ route('proker.summary', $proker) }}" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <button type="submit" :disabled="busy" class="h-8 rounded-lg px-3 text-[13px] font-medium ring-1 ring-line hover:bg-black/5 disabled:opacity-50" x-text="busy ? 'Menyusun…' : '{{ $proker->status === \App\Enums\ProkerStatus::Selesai ? 'Buat rangkuman' : 'Buat saran' }}'">{{ $proker->status === \App\Enums\ProkerStatus::Selesai ? 'Buat rangkuman' : 'Buat saran' }}</button>
                </form>
            </div>
            @if (session('ai_summary'))
                <p class="mt-3 whitespace-pre-line" role="status">{{ session('ai_summary') }}</p>
                <p class="mt-2 text-[13px] text-muted">Ditulis AI, periksa sebelum dipakai.</p>
            @elseif (session('ai_error'))
                <p class="mt-3 text-bad" role="alert">{{ session('ai_error') }}</p>
            @else
                <p class="mt-2 text-[13px] text-muted">Nama proker, nama divisi, judul jobdesc, tenggat, jumlah to-do (judul to-do tidak), jumlah panitia, nama divisi tanpa koordinator, serta angka anggaran dan budget dikirim ke Google (Gemini). Nama orang, NIM, email, nomor telepon, dan deskripsi proker tidak dikirim.</p>
            @endif
        </section>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_384px]">
        {{-- Jobdesc and targets, one card per division --}}
        <div class="flex min-w-0 flex-col gap-4">
            @if ($canEdit)
                <section class="rounded-xl border border-line p-5">
                    <h2 class="text-base font-semibold">Tinjauan & Status</h2>

                    @if ($proker->status === \App\Enums\ProkerStatus::Usulan)
                        <p class="mt-1 text-[13px] text-muted">Proker masih berstatus Usulan. Setujui untuk memulai pembentukan panitia.</p>
                        <form action="{{ route('proker.status.update', $proker->id) }}" method="POST" class="mt-4">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{\App\Enums\ProkerStatus::PembentukanPanitia->value}}">
                            <button type="submit" class="h-9 rounded-[10px] bg-accent px-4 font-medium text-white hover:bg-accent/90">Setujui Proker</button>
                        </form>
                    @else
                        @php
                            $nextStatus = match ($proker->status) {
                                \App\Enums\ProkerStatus::PembentukanPanitia => [\App\Enums\ProkerStatus::Berjalan, 'Mulai Pelaksanaan'],
                                \App\Enums\ProkerStatus::Berjalan => [\App\Enums\ProkerStatus::Lpj, 'Masuk Tahap LPJ'],
                                \App\Enums\ProkerStatus::Lpj => [\App\Enums\ProkerStatus::Selesai, 'Tandai Selesai'],
                                default => [null, null],
                            };
                        @endphp
                        <p class="mt-1 text-[13px] text-muted">Anda dapat mengelola susunan panitia, jobdesc, dan mengubah status proker.</p>
                        @if ($nextStatus[0])
                            <form action="{{ route('proker.status.update', $proker->id) }}" method="POST" class="mt-4">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $nextStatus[0]->value }}">
                                <button type="submit" class="h-9 rounded-[10px] bg-accent px-4 font-medium text-white hover:bg-accent/90">{{ $nextStatus[1] }}</button>
                            </form>
                        @else
                            <p class="mt-3 text-[13px] text-good font-medium">Proker telah selesai.</p>
                        @endif
                    @endif
                </section>
            @endif

            @if ($canEdit)
                <section class="rounded-xl border border-line p-5">
                    <h2 class="text-base font-semibold">Pimpinan proker</h2>
                    <p class="mt-0.5 text-[13px] text-muted">Urutan: PJ → HOD → Koordinator → Anggota. Satu orang, satu peran.</p>
                    <div class="mt-4 grid gap-4">
                        @foreach ([
                            ['PJ', 'Penanggung jawab utama proker.', route('proker.ketupel.update', $proker->id), $ketupelCandidates, \App\Models\ProkerAssignment::ROLE_KETUPEL],
                            ['HOD Proker', 'Mengatur rapat, timeline, to-do, dan oprec.', route('proker.hod.update', $proker->id), $hodCandidates, \App\Models\ProkerAssignment::ROLE_HOD],
                        ] as [$label, $hint, $action, $candidates, $leadRole])
                            <form method="POST" action="{{ $action }}">
                                @csrf
                                @method('PUT')
                                <label class="block font-medium" for="lead-{{ $leadRole }}">{{ $label }}</label>
                                <p class="text-[13px] text-muted">{{ $hint }}</p>
                                <div class="mt-2 flex gap-2">
                                    <select id="lead-{{ $leadRole }}" name="membership_id" class="field min-w-0 flex-1">
                                        <option value="">Belum ditunjuk</option>
                                        @foreach ($candidates as $m)
                                            <option value="{{ $m->id }}" @selected($proker->assignments->firstWhere('role', $leadRole)?->membership_id === $m->id)>{{ $m->user->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="h-10 shrink-0 rounded-[10px] bg-accent px-4 font-medium text-white" aria-label="Simpan {{ $label }}">Simpan</button>
                                </div>
                            </form>
                        @endforeach
                    </div>
                    <p class="mt-3 text-[13px] text-muted">Koordinator dan anggota diatur di kartu tiap divisi di bawah.</p>
                </section>

                <details class="rounded-xl border border-line p-5" @if ($errors->hasAny(['name', 'starts_on', 'location'])) open @endif>
                    <summary class="cursor-pointer text-base font-semibold">Ubah nama, tanggal, dan lokasi</summary>
                    <form method="POST" action="{{ route('proker.update', $proker->id) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                        @csrf
                        @method('PATCH')
                        <label class="sm:col-span-2"><span class="mb-1.5 block font-medium">Nama proker</span>
                            <input name="name" required maxlength="100" value="{{ old('name', $proker->name) }}" class="field"></label>
                        <label><span class="mb-1.5 block font-medium">Hari-H</span>
                            <input type="date" name="starts_on" required value="{{ old('starts_on', $proker->starts_on?->format('Y-m-d')) }}" class="field"></label>
                        <label><span class="mb-1.5 block font-medium">Lokasi</span>
                            <input name="location" maxlength="120" value="{{ old('location', $proker->location) }}" class="field"></label>
                        <div class="text-right sm:col-span-2"><button type="submit" class="h-9 rounded-[10px] bg-accent px-4 font-medium text-white">Simpan proker</button></div>
                    </form>
                </details>
            @endif

            @if (in_array($proker->status, [\App\Enums\ProkerStatus::PembentukanPanitia, \App\Enums\ProkerStatus::Berjalan], true))
                <section class="rounded-xl border border-line p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">Susunan Panitia</h2>
                        @if ($canEdit)
                            <span class="text-[13px] text-muted">Gunakan menu divisi di bawah untuk tambah/hapus anggota.</span>
                        @endif
                    </div>
                    
                    <div class="mt-4 overflow-x-auto rounded-lg border border-line">
                        <table class="w-full text-left text-[13px]">
                            <thead class="bg-frame/30 text-muted uppercase tracking-wider font-medium">
                                <tr>
                                    <th class="px-4 py-2 border-b border-line">Divisi</th>
                                    <th class="px-4 py-2 border-b border-line">Koordinator</th>
                                    <th class="px-4 py-2 border-b border-line text-center">Anggota</th>
                                    <th class="px-4 py-2 border-b border-line">Jobdesc Utama</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @php
                                    $processedDivisions = [];
                                @endphp
                                @foreach ($proker->divisions as $div)
                                    <tr>
                                        <td class="px-4 py-3 font-medium">{{ $div->name }}</td>
                                        <td class="px-4 py-3">
                                            @php
                                                $koors = $proker->assignments
                                                    ->where('proker_division_id', $div->id)
                                                    ->where('role', \App\Models\ProkerAssignment::ROLE_KOORDINATOR);
                                            @endphp
                                            {{ $koors->map(fn($a) => $a->membership->user->name)->implode(', ') ?: '–' }}
                                        </td>
                                        <td class="px-4 py-3 text-center tabular-nums">
                                            {{ $proker->assignments->where('proker_division_id', $div->id)->where('role', \App\Models\ProkerAssignment::ROLE_MEMBER)->count() }}
                                        </td>
                                        <td class="px-4 py-3 text-muted truncate max-w-[200px]">
                                            {{ $div->jobdescs->take(2)->pluck('title')->implode(', ') ?: '–' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <div>
                <h2 class="text-base font-semibold">Jobdesc dan target per divisi</h2>
                <p class="mt-0.5 text-[13px] text-muted" x-text="canEdit ? 'Target dihitung mundur dari Hari-H. Centang kalau sudah selesai.' : 'Target dihitung mundur dari Hari-H. Hanya HOD yang bisa mengubah jobdesc.'"></p>
            </div>

            <template x-for="div in divisions" :key="div.name">
                <section class="rounded-xl border border-line p-5">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h3 class="text-base font-semibold" x-text="div.name"></h3>
                        <p class="text-[13px] tabular-nums text-muted" x-text="progress(div).done + ' dari ' + progress(div).total + ' selesai'"></p>
                    </div>
                    <p class="mt-0.5 text-[13px] text-muted" x-text="div.assignments.filter(a => a.role === 'koordinator').length ? 'Koordinator: ' + div.assignments.filter(a => a.role === 'koordinator').map(a => a.membership.user.name).join(', ') : 'Belum ada koordinator'"></p>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-line" role="progressbar" :aria-valuenow="progress(div).pct" aria-valuemin="0" aria-valuemax="100" :aria-label="'Progres ' + div.name">
                        <div class="h-full rounded-full bg-actual" :style="'width: ' + progress(div).pct + '%'"></div>
                    </div>

                    <ul class="mt-3">
                        <template x-for="j in div.jobdescs" :key="j.id">
                            <li class="flex items-start gap-3 border-t border-line py-2.5 first:border-t-0">
                                <input type="checkbox" x-model="j.done" @change="toggleJobdesc(j)" :disabled="!canEdit" class="mt-0.5 size-4 shrink-0 accent-accent disabled:opacity-60">
                                <span class="min-w-0 flex-1" :class="j.done && 'text-muted line-through'" x-text="j.title"></span>
                                <span class="shrink-0 text-[13px] tabular-nums text-muted" x-text="targetLabel(j.days_before) + ' · ' + fmtShort(dateFor(j.days_before))"></span>
                                <span x-show="status(j) !== 'Belum'" class="shrink-0 rounded-full px-2 py-0.5 text-[13px]"
                                      :class="status(j) === 'Selesai' ? 'bg-[#e6f4ec] text-good' : 'bg-[#fbe9e7] text-bad'" x-text="status(j)"></span>
                                <button type="button" x-show="canEdit" @click="removeJobdesc(div, j.id)" class="px-1 text-muted hover:text-ink">×</button>
                            </li>
                        </template>
                    </ul>

                    @if ($canEdit)
                    <div class="mt-4 border-t border-line pt-4">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-medium">Panitia Divisi</h4>
                        </div>
                        
                        <div class="space-y-3">
                            <div>
                                <p class="text-[12px] text-muted mb-1.5">Koordinator</p>
                                <div class="flex flex-wrap gap-2 mb-2">
                                    <template x-for="a in div.assignments.filter(a => a.role === 'koordinator')" :key="a.id">
                                        <div class="flex items-center gap-1.5 rounded-full py-0.5 pl-0.5 pr-1.5 ring-1 ring-line bg-white">
                                            <span class="inline-flex size-5 items-center justify-center rounded-full text-[10px] font-medium bg-frame/50" x-text="a.membership.user.name.split(' ').slice(0,2).map(w => w[0]).join('')"></span>
                                            <span class="text-[12px]" x-text="a.membership.user.name"></span>
                                            <button type="button" @click="removeAssignment(div, a.id)" class="text-muted hover:text-bad">×</button>
                                        </div>
                                    </template>
                                </div>
                                <div class="flex gap-2" x-data="{ query: '' }">
                                    <div class="flex-1">
                                        <input 
                                            :list="'koor-list-' + div.id"
                                            x-model="query"
                                            placeholder="Ketik nama koordinator..." 
                                            class="field text-[12px] h-8 w-full"
                                            @input="
                                                const match = members.find(m => m.name === query);
                                                if (match) { addKoor = match.id; }
                                            "
                                        >
                                        <datalist :id="'koor-list-' + div.id">
                                            <template x-for="m in members" :key="m.id">
                                                <option :value="m.name"></option>
                                            </template>
                                        </datalist>
                                    </div>
                                    <button type="button" @click="addAssignment(div, 'koordinator', addKoor); query = ''; addKoor = '';" class="h-8 px-3 text-[12px] rounded-lg bg-accent text-white">Tambah</button>
                                </div>
                            </div>

                            <div>
                                <p class="text-[12px] text-muted mb-1.5">Anggota</p>
                                <div class="flex flex-wrap gap-2 mb-2">
                                    <template x-for="a in div.assignments.filter(a => a.role === 'member')" :key="a.id">
                                        <div class="flex items-center gap-1.5 rounded-full py-0.5 pl-0.5 pr-1.5 ring-1 ring-line bg-white">
                                            <span class="inline-flex size-5 items-center justify-center rounded-full text-[10px] font-medium bg-frame/50" x-text="a.membership.user.name.split(' ').slice(0,2).map(w => w[0]).join('')"></span>
                                            <span class="text-[12px]" x-text="a.membership.user.name"></span>
                                            <button type="button" @click="removeAssignment(div, a.id)" class="text-muted hover:text-bad">×</button>
                                        </div>
                                    </template>
                                </div>
                                <div class="flex gap-2" x-data="{ query: '' }">
                                    <div class="flex-1">
                                        <input 
                                            :list="'member-list-' + div.id"
                                            x-model="query"
                                            placeholder="Ketik nama anggota..." 
                                            class="field text-[12px] h-8 w-full"
                                            @input="
                                                const match = members.find(m => m.name === query);
                                                if (match) { addMember = match.id; }
                                            "
                                        >
                                        <datalist :id="'member-list-' + div.id">
                                            <template x-for="m in members" :key="m.id">
                                                <option :value="m.name"></option>
                                            </template>
                                        </datalist>
                                    </div>
                                    <button type="button" @click="addAssignment(div, 'member', addMember); query = ''; addMember = '';" class="h-8 px-3 text-[12px] rounded-lg bg-accent text-white">Tambah</button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end">
                            <button type="button" @click="saveAssignments(div)" class="h-9 px-5 rounded-[10px] bg-accent font-medium text-white hover:bg-accent/90">Simpan Perubahan</button>
                        </div>
                    </div>
                    @endif
                    <p x-show="div.jobdescs.length === 0" class="mt-3 text-[13px] text-muted">Belum ada jobdesc untuk divisi ini.</p>

                    <form x-show="canEdit" @submit.prevent="addJobdesc(div)" class="mt-3 flex flex-wrap items-center gap-2 border-t border-line pt-3">
                        <input type="text" x-model="jobdescDraft[div.name].title" maxlength="120" placeholder="Jobdesc baru" class="field min-w-0 flex-1" :aria-label="'Jobdesc baru untuk ' + div.name">
                        <label class="flex items-center gap-1.5 text-[13px] text-muted">
                            <span>Target H-</span>
                            <input type="number" x-model.number="jobdescDraft[div.name].h" min="-60" max="365" class="field w-16! px-2! text-center" aria-label="Target, hari sebelum Hari-H">
                        </label>
                        <button type="submit" class="h-10 rounded-[10px] px-4 ring-1 ring-line hover:bg-black/5">Tambah</button>
                        <p x-show="jobdescError[div.name]" x-text="jobdescError[div.name]" role="alert" class="basis-full text-[13px] text-bad"></p>
                    </form>
                </section>
            </template>
        </div>

        {{-- Weekly meetings --}}
        <aside class="flex min-w-0 flex-col gap-6">
            <section>
                <h2 class="mb-2 text-base font-semibold">Jadwal rapat mingguan</h2>
                <div class="rounded-xl border border-line">
                    <ul>
                        <template x-for="r in rapat" :key="r.id">
                            <li class="flex items-start gap-3 border-b border-line p-4">
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium" x-text="scopeLabel(r.scope)"></p>
                                    <p class="text-[13px] text-muted" x-text="'Setiap ' + dayName(r.weekday) + ' · ' + r.time + ' · ' + (r.place || 'Tempat belum diisi')"></p>
                                </div>
                                <button type="button" x-show="canMeet" @click="removeRapat(r.id)" class="px-1 text-muted hover:text-ink" :aria-label="'Hapus ' + scopeLabel(r.scope)">×</button>
                            </li>
                        </template>
                    </ul>
                    <p x-show="rapat.length === 0" class="border-b border-line p-4 text-muted last:border-b-0" x-text="canMeet ? 'Belum ada jadwal rapat. Tambahkan rapat mingguan pertama di bawah.' : 'Belum ada jadwal rapat.'"></p>

                    <form x-show="canMeet" @submit.prevent="addRapat()" class="grid grid-cols-2 gap-3 p-4">
                        <label class="col-span-2">
                            <span class="mb-1.5 block font-medium">Rapat</span>
                            <select x-model="rapatDraft.scope" class="field">
                                <option value="pleno">Rapat Pleno (semua panitia)</option>
                                <option value="koor">Rapat Koordinator dan HOD</option>
                                <template x-for="div in divisions" :key="div.name">
                                    <option :value="'div:' + div.name" x-text="'Rapat divisi ' + div.name"></option>
                                </template>
                            </select>
                        </label>
                        <label>
                            <span class="mb-1.5 block font-medium">Hari</span>
                            <select x-model="rapatDraft.day" class="field">
                                <template x-for="w in weekdays" :key="w.day">
                                    <option :value="w.day" x-text="w.name"></option>
                                </template>
                            </select>
                        </label>
                        <label>
                            <span class="mb-1.5 block font-medium">Jam</span>
                            <input type="time" x-model="rapatDraft.time" class="field">
                        </label>
                        <label class="col-span-2">
                            <span class="mb-1.5 block font-medium">Tempat <span class="font-normal text-muted">(opsional)</span></span>
                            <input type="text" x-model="rapatDraft.place" maxlength="80" placeholder="mis. Zoom atau Ruang Himpunan" class="field">
                        </label>
                        <button type="submit" class="col-span-2 h-9 rounded-[10px] bg-accent px-4 font-medium text-white">Tambah jadwal</button>
                        <p x-show="rapatError" x-text="rapatError" role="alert" class="col-span-2 text-[13px] text-bad"></p>
                    </form>
                </div>
            </section>

            <section>
                <h2 class="mb-2 text-base font-semibold">Rapat berikutnya</h2>
                <ul class="rounded-xl border border-line">
                    <template x-for="m in meetings.slice(0, 6)" :key="m.date + m.id">
                        <li class="flex items-start gap-3 border-b border-line p-4 last:border-b-0">
                            <span class="w-16 shrink-0 tabular-nums text-muted" x-text="dayName(new Date(m.date + 'T00:00:00').getDay()).slice(0, 3) + ', ' + fmtShort(m.date)"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block" x-text="scopeLabel(m.scope)"></span>
                                <span class="block text-[13px] tabular-nums text-muted" x-text="m.time + (m.place ? ' · ' + m.place : '')"></span>
                            </span>
                        </li>
                    </template>
                </ul>
                <p x-show="meetings.length === 0" class="rounded-xl border border-line p-4 text-muted"
                   x-text="daysLeft < 0 ? 'Hari-H sudah lewat.' : 'Belum ada rapat terjadwal.'"></p>
                <p x-show="meetings.length > 6" class="mt-2 text-[13px] tabular-nums text-muted" x-text="'dan ' + (meetings.length - 6) + ' rapat lagi sampai Hari-H'"></p>
            </section>
        </aside>
    </div>
</div>
@endsection
