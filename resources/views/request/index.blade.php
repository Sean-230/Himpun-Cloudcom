@extends('layouts.app')
@section('title', 'Request Antar Divisi — Himpun')

@php
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $tgl = fn (string $d) => \Carbon\Carbon::parse($d)->day.' '.$bulan[\Carbon\Carbon::parse($d)->month].' '.\Carbon\Carbon::parse($d)->year;

    $pill = [
        'Menunggu' => 'bg-[#fbf0dc] text-warn',
        'Diproses' => 'bg-[#e8f0f7] text-actual',
        'Selesai'  => 'bg-[#e6f4ec] text-good',
        'Ditolak'  => 'bg-black/5 text-muted',
    ];

    $reqList = collect($sentRequests)->merge($receivedRequests)->unique('id')->sortByDesc('created_at');
    $tabs = [
        'semua'    => ['Semua request', $reqList->count()],
        'Menunggu' => ['Menunggu respon', $reqList->where('status', 'Menunggu')->count()],
        'Diproses' => ['Sedang dikerjakan', $reqList->where('status', 'Diproses')->count()],
        'Selesai'  => ['Selesai', $reqList->whereIn('status', ['Selesai', 'Ditolak'])->count()],
    ];

    // Only the create form's fields reopen the modal; status errors (from accept/reject) show on the page.
    $createFields = ['proker_id', 'from_proker_division_id', 'to_proker_division_id', 'title', 'due_on', 'note'];
    $divisiList = $myCoordinatedProkers->isEmpty()
        ? collect()
        : \App\Models\ProkerDivision::whereIn('proker_id', $myCoordinatedProkers->keys())->get(['id', 'name', 'proker_id']);
@endphp

@section('content')
@include('realtime')
<div x-data="{
    tab: 'semua',
    showModal: @js($canCreate && $errors->hasAny($createFields)),
    filterDivisi: 'semua',
    selectedProker: @js(old('proker_id', $myCoordinatedProkers->keys()->first() ?? '')),
    dariDivisi: '',
    dariDivisiId: '',
    keDivisi: @js(old('to_proker_division_id', '')),
    divisiList: @js($divisiList->map(fn ($d) => ['id' => $d->id, 'name' => $d->name, 'proker_id' => $d->proker_id])->values()),
    prokerMap: @js($myCoordinatedProkers->map(fn ($as) => ['name' => $as->first()->prokerDivision?->name, 'id' => $as->first()->prokerDivision?->id])),
    moveTab(step) {
        const tabs = [...this.$refs.tablist.querySelectorAll('[role=tab]')];
        const next = tabs[(Math.max(tabs.indexOf(document.activeElement), 0) + step + tabs.length) % tabs.length];
        next.focus();
        this.tab = next.dataset.tab;
    },
    init() {
        this.$watch('selectedProker', (val) => {
            const div = this.prokerMap[val];
            this.dariDivisi = div?.name || '';
            this.dariDivisiId = div?.id || '';
            this.keDivisi = '';
        });
        const div = this.prokerMap[this.selectedProker];
        this.dariDivisi = div?.name || '';
        this.dariDivisiId = div?.id || '';
    }
}">
    {{-- Header Halaman --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-[22px] font-semibold leading-tight">Request antar divisi</h1>
            <p class="mt-0.5 text-muted">Koordinasi kebutuhan operasional lintas koordinator divisi</p>
        </div>
        @if ($canCreate)
            <button type="button" @click="showModal = true" class="inline-flex h-9 items-center gap-2 rounded-[10px] bg-accent px-4 font-medium text-white hover:opacity-95">
                <span>+ Buat request baru</span>
            </button>
        @endif
    </div>

    {{-- Alert Notifikasi Sukses --}}
    @if (session('success'))
        <div class="mt-4 flex items-center justify-between rounded-xl border border-line bg-[#e6f4ec] px-4 py-3 text-[13px] text-good">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="font-medium hover:underline">Tutup</button>
        </div>
    @endif

    {{-- Alert Error Aksi Status --}}
    @if ($errors->has('status'))
        <div class="mt-4 rounded-xl border border-line bg-[#fbf0dc] px-4 py-3 text-[13px] text-warn">{{ $errors->first('status') }}</div>
    @endif

    {{-- Tab Filter & Filter Divisi --}}
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-b border-line">
        <div class="flex gap-5 overflow-x-auto" role="tablist" x-ref="tablist" @keydown.right.prevent="moveTab(1)" @keydown.left.prevent="moveTab(-1)">
            @foreach ($tabs as $key => [$label, $count])
                <button type="button" role="tab" id="tab-{{ $key }}" data-tab="{{ $key }}" aria-controls="request-panel"
                        @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}' ? 'true' : 'false'"
                        :tabindex="tab === '{{ $key }}' ? 0 : -1"
                        class="-mb-px whitespace-nowrap border-b-2 pb-2.5 focus:outline-none focus:ring-2 focus:ring-accent/40"
                        :class="tab === '{{ $key }}' ? 'border-accent font-medium' : 'border-transparent text-muted hover:text-ink'">
                    {{ $label }} <span class="tabular-nums text-muted">{{ $count }}</span>
                </button>
            @endforeach
        </div>

        @if($me['role'] === 'hod')
            <select x-model="filterDivisi" aria-label="Filter divisi" class="mb-2 h-8 rounded-lg bg-white px-2.5 text-[13px] ring-1 ring-line">
                <option value="semua">Semua divisi</option>
                @foreach ($divisions as $div)
                    <option value="{{ $div->name }}">{{ $div->name }}</option>
                @endforeach
            </select>
        @endif
    </div>

    {{-- Daftar Request Antar-Koordinator --}}
    <div id="request-panel" role="tabpanel" class="mt-6 flex flex-col gap-3">
        @forelse ($reqList as $req)
            @php
                $tabMatch = $req['status'] === 'Ditolak' ? 'Selesai' : $req['status'];
            @endphp
            <article
                x-show="(tab === 'semua' || tab === {{ \Illuminate\Support\Js::from($tabMatch) }}) && (filterDivisi === 'semua' || filterDivisi === {{ \Illuminate\Support\Js::from($req->fromDivision?->name) }} || filterDivisi === {{ \Illuminate\Support\Js::from($req->toDivision?->name) }})"
                class="rounded-xl border border-line bg-white p-5 transition-colors hover:border-black/20">

                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        {{-- Alur Divisi: Dari -> Ke --}}
                        <div class="flex flex-wrap items-center gap-2 text-[13px]">
                            <span class="rounded-md bg-black/5 px-2 py-0.5 font-medium text-ink">{{ $req->fromDivision?->name ?? '?' }}</span>
                            <span class="text-muted">→</span>
                            <span class="rounded-md bg-black/5 px-2 py-0.5 font-medium text-ink">{{ $req->toDivision?->name ?? '?' }}</span>
                            <span class="text-muted">· {{ $req->proker?->name ?? '?' }}</span>
                            <span class="text-muted">· {{ $req->created_at->diffForHumans() }}</span>
                        </div>

                        <h2 class="mt-2 text-base font-semibold text-ink">{{ $req->title }}</h2>
                        <p class="mt-1 text-[13px] text-muted">{{ $req->note }}</p>
                    </div>

                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[13px] {{ $pill[$req->status] ?? 'bg-black/5 text-muted' }}">
                        {{ $req->status }}
                    </span>
                </div>

                {{-- Footer Kartu: Info Koordinator, Tenggat & Tombol Aksi --}}
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3 text-[13px]">
                    <div class="flex flex-wrap items-center gap-4 text-muted">
                        <span class="flex items-center gap-1.5">
                            <x-avatar :name="$req->fromUser?->name" />
                            <span>Dari: <strong class="font-medium text-ink">{{ $req->fromUser?->name }}</strong></span>
                        </span>
                        <span>•</span>
                        <span class="flex items-center gap-1.5">
                            <x-avatar :name="$req->toUser?->name" />
                            <span>Untuk: <strong class="font-medium text-ink">{{ $req->toUser?->name }}</strong></span>
                        </span>
                        <span>•</span>
                        <span class="tabular-nums">Tenggat: <strong class="font-medium text-ink">{{ $req->due_on->format('d M Y') }}</strong></span>
                    </div>

                    {{-- Aksi Koordinator Tujuan --}}
                    <div class="flex items-center gap-2">
                        @if ($req->status === 'Menunggu' && $req->to_user_id === ($user->id ?? null))
                            <form method="POST" action="{{ route('request.update-status', $req->id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Ditolak">
                                <button type="submit" class="h-8 rounded-lg px-3 text-[13px] text-muted ring-1 ring-line hover:bg-black/5 hover:text-ink">
                                    Tolak
                                </button>
                            </form>
                            <form method="POST" action="{{ route('request.update-status', $req->id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Diproses">
                                <button type="submit" class="h-8 rounded-lg bg-accent px-3 text-[13px] font-medium text-white hover:opacity-95">
                                    Terima & Kerjakan
                                </button>
                            </form>
                        @elseif ($req->status === 'Diproses' && $req->to_user_id === ($user->id ?? null))
                            <form method="POST" action="{{ route('request.update-status', $req->id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Selesai">
                                <button type="submit" class="h-8 rounded-lg bg-[#e6f4ec] px-3 text-[13px] font-medium text-good hover:opacity-90">
                                    Tandai Selesai
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-line p-8 text-center text-muted">
                Belum ada permintaan antar-divisi.
            </div>
        @endforelse
    </div>

    {{-- Modal Form Buat Request Baru --}}
    @if ($canCreate)
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="showModal = false">
        <div class="w-full max-w-lg rounded-2xl border border-line bg-white p-6" @click.outside="showModal = false">
            <div class="flex items-center justify-between border-b border-line pb-3">
                <h2 class="text-base font-semibold">Buat request ke divisi lain</h2>
                <button type="button" @click="showModal = false" class="text-muted hover:text-ink">✕</button>
            </div>

            @if ($errors->hasAny($createFields))
                <div class="mt-3 rounded-lg bg-[#fbf0dc] p-3 text-[13px] text-warn">
                    {{ $errors->first() }}
                </div>
            @endif

                <form method="POST" action="{{ route('request.store') }}" class="mt-4 flex flex-col gap-4">
                    @csrf

                    <div>
                        <label class="block text-[13px] font-medium text-ink">Program Kerja (Proker)</label>
                        <select name="proker_id" x-model="selectedProker" required class="mt-1 h-9 w-full rounded-lg bg-white px-3 text-sm ring-1 ring-line">
                            <option value="">Pilih Proker</option>
                            @foreach ($myCoordinatedProkers as $prokerId => $assignments)
                                <option value="{{ $prokerId }}">{{ $assignments->first()->proker->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-[13px] font-medium text-ink">Dari Divisi (Pengirim)</label>
                            <div class="mt-1 flex h-9 w-full items-center rounded-lg bg-black/5 px-3 text-sm ring-1 ring-line text-muted">
                                <span x-text="dariDivisi || 'Pilih Proker dulu'"></span>
                            </div>
                            <input type="hidden" name="from_proker_division_id" x-model="dariDivisiId">
                        </div>

                        <div>
                            <label class="block text-[13px] font-medium text-ink">Ke Divisi (Tujuan)</label>
                            <select name="to_proker_division_id" x-model="keDivisi" required class="mt-1 h-9 w-full rounded-lg bg-white px-3 text-sm ring-1 ring-line">
                                <option value="">Pilih Divisi Tujuan</option>
                                <template x-for="div in divisiList.filter(d => d.proker_id == selectedProker && String(d.id) !== String(dariDivisiId))" :key="div.id">
                                    <option :value="div.id" x-text="div.name"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                <div>
                    <label class="block text-[13px] font-medium text-ink">Kebutuhan / Judul Request</label>
                    <input type="text" name="title" value="{{ old('title') }}" required
                           placeholder="Contoh: Peminjaman 2 kamera & tripod untuk liputan"
                           class="mt-1 h-9 w-full rounded-lg bg-white px-3 text-sm ring-1 ring-line placeholder:text-muted">
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-ink">Tenggat Dibutuhkan</label>
                    <input type="date" name="due_on" value="{{ old('due_on', now()->addDays(3)->format('Y-m-d')) }}" required
                           class="mt-1 h-9 w-full rounded-lg bg-white px-3 text-sm ring-1 ring-line">
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-ink">Detail Spesifikasi / Catatan</label>
                    <textarea name="note" rows="3" placeholder="Jelaskan detail ukuran, jumlah barang, atau lokasi penggunaan..."
                              class="mt-1 w-full rounded-lg bg-white p-3 text-sm ring-1 ring-line placeholder:text-muted">{{ old('note') }}</textarea>
                </div>

                    <div class="mt-2 flex items-center justify-end gap-2 border-t border-line pt-4">
                        <button type="button" @click="showModal = false" class="h-9 rounded-[10px] px-4 text-sm text-muted ring-1 ring-line hover:bg-black/5 hover:text-ink">
                            Batal
                        </button>
                        <button type="submit" class="h-9 rounded-[10px] bg-accent px-4 text-sm font-medium text-white hover:opacity-95">
                            Kirim Request
                        </button>
                    </div>
                </form>
        </div>
    </div>
    @endif
</div>
@endsection