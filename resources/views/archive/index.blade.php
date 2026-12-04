@extends('layouts.app')
@section('title', 'Berkas — Himpun')

@php use App\Models\BudgetEntry; use App\Models\Document; @endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-[22px] font-semibold leading-tight">Berkas</h1>
        <p class="mt-0.5 text-muted">Rangkuman tiap periode dan file prokernya.</p>
    </div>

    @if (session('success'))
        <div role="status" class="rounded-xl border border-line bg-[#e6f4ec] px-4 py-3 text-[13px] text-good">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-line bg-[#fff2f2] px-4 py-3 text-[13px] text-bad">{{ $errors->first() }}</div>
    @endif

    <nav aria-label="Pilih periode" class="flex flex-wrap gap-2 text-[13px]">
        @foreach ($terms as $t)
            <a href="{{ route('archive.index', ['periode' => $t->id]) }}" @if ($t->is($term)) aria-current="page" @endif
               @class(['flex h-9 items-center rounded-lg px-4 font-medium', 'bg-accent text-white' => $t->is($term), 'border border-line hover:bg-black/5' => ! $t->is($term)])>
                {{ $t->name }}{{ $t->is_active ? ' (sekarang)' : '' }}
            </a>
        @endforeach
    </nav>
    @if ($terms->count() === 1)
        <p class="text-[13px] text-muted">Belum ada periode sebelumnya.</p>
    @endif

    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-line bg-line lg:grid-cols-4">
        @foreach ([
            'Proker selesai' => $report['finished'].' / '.$report['prokers']->count(),
            'Anggota' => $report['members'],
            'To-do selesai' => $report['tasksDone'].' / '.$report['tasks'],
            'Sisa kas' => BudgetEntry::rupiah($report['budget']['sisa']),
        ] as $label => $value)
            <div class="bg-white p-4">
                <dt class="text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-[20px] leading-none tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @if (filled(config('services.gemini.key')) && $report['prokers']->isNotEmpty())
        <section class="rounded-xl border border-line p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold">Rangkuman AI {{ $term->name }}</h2>
                <form method="POST" action="{{ route('archive.summary', $term->id) }}" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <button type="submit" :disabled="busy" class="h-8 rounded-lg px-3 text-[13px] font-medium ring-1 ring-line hover:bg-black/5 disabled:opacity-50" x-text="busy ? 'Menyusun…' : 'Buat rangkuman'">Buat rangkuman</button>
                </form>
            </div>
            @if (session('ai_term') === $term->id && session('ai_summary'))
                <p data-realtime-ask class="mt-3 whitespace-pre-line" role="status">{{ session('ai_summary') }}</p>
                <p class="mt-2 text-[13px] text-muted">Ditulis AI, periksa sebelum dipakai.</p>
            @elseif (session('ai_term') === $term->id && session('ai_error'))
                <p class="mt-3 text-bad" role="alert">{{ session('ai_error') }}</p>
            @else
                <p class="mt-2 text-[13px] text-muted">Nama proker, status, tanggal, jumlah panitia dan angka anggaran dikirim ke Google (Gemini). Nama anggota dan isi file tidak dikirim.</p>
            @endif
        </section>
    @endif

    <section class="overflow-x-auto rounded-xl border border-line p-5">
        <h2 class="text-base font-semibold">Proker {{ $term->name }}</h2>
        <table class="mt-3 w-full text-left text-[13px]">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="py-2 pr-3 font-medium">Proker</th>
                    <th class="py-2 pr-3 font-medium">Hari-H</th>
                    <th class="py-2 pr-3 font-medium">PJ</th>
                    <th class="py-2 pr-3 text-right font-medium">Panitia</th>
                    <th class="py-2 pr-3 text-right font-medium">Jobdesc</th>
                    <th class="py-2 pr-3 text-right font-medium">Budget</th>
                    <th class="py-2 pr-3 text-right font-medium">Rencana</th>
                    <th class="py-2 pr-3 text-right font-medium">Realisasi</th>
                    <th class="py-2 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="tabular-nums">
                @forelse ($report['prokers'] as $p)
                    <tr class="border-b border-line/60">
                        <td class="py-2 pr-3 font-medium"><a href="{{ route('proker.show', $p['id']) }}" class="hover:underline">{{ $p['name'] }}</a></td>
                        <td class="whitespace-nowrap py-2 pr-3">{{ $p['date']?->translatedFormat('d M Y') ?? '–' }}</td>
                        <td class="py-2 pr-3">{{ $p['ketupel'] ?? '–' }}</td>
                        <td class="py-2 pr-3 text-right">{{ $p['committee'] }}</td>
                        <td class="whitespace-nowrap py-2 pr-3 text-right">{{ $p['done'] }} / {{ $p['jobdescs'] }}</td>
                        <td class="whitespace-nowrap py-2 pr-3 text-right">
                            {{ $p['limit'] === null ? '–' : BudgetEntry::rupiah($p['limit']) }}
                            @if ($p['over'])<span class="block text-bad">Melebihi budget</span>@endif
                        </td>
                        <td class="whitespace-nowrap py-2 pr-3 text-right">{{ BudgetEntry::rupiah($p['budget']['rencana']) }}</td>
                        <td class="whitespace-nowrap py-2 pr-3 text-right {{ $p['budget']['persen'] > 100 ? 'text-bad' : '' }}">{{ BudgetEntry::rupiah($p['budget']['realisasi']) }}</td>
                        <td class="whitespace-nowrap py-2">{{ $p['status']->label() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-3 text-muted">Belum ada proker di periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="rounded-xl border border-line p-5">
        <h2 class="text-base font-semibold">File</h2>
        <ul class="mt-2">
            @forelse ($documents as $document)
                <li class="flex flex-wrap items-center justify-between gap-3 border-b border-line/60 py-3">
                    <div>
                        <p class="font-medium">{{ $document->title }}</p>
                        <p class="text-[13px] text-muted">{{ Document::TYPES[$document->type] ?? $document->type }} · {{ $document->proker->name }} · {{ $document->created_at?->translatedFormat('d M Y') }}@if ($document->uploader) · {{ $document->uploader->name }}@endif</p>
                    </div>
                    <div class="flex items-center gap-4 text-[13px]">
                        <a href="{{ route('archive.download', $document) }}" class="font-medium text-accent hover:underline">Unduh</a>
                        <form method="POST" action="{{ route('archive.destroy', $document) }}" onsubmit="return confirm('Hapus berkas ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-bad hover:underline" aria-label="Hapus {{ $document->title }}">Hapus</button>
                        </form>
                    </div>
                </li>
            @empty
                <li class="py-2 text-[13px] text-muted">Belum ada file di periode ini.</li>
            @endforelse
        </ul>

        @if ($report['prokers']->isNotEmpty())
            <form method="POST" action="{{ route('archive.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-3 text-[13px] sm:grid-cols-2">
                @csrf
                <label class="flex flex-col gap-1">Proker
                    <select name="proker_id" required class="h-9 rounded-lg border border-line px-2">
                        @foreach ($report['prokers'] as $p)
                            <option value="{{ $p['id'] }}" @selected((int) old('proker_id') === $p['id'])>{{ $p['name'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1">Jenis
                    <select name="type" required class="h-9 rounded-lg border border-line px-2">
                        @foreach (Document::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1">Judul
                    <input name="title" required maxlength="150" value="{{ old('title') }}" class="h-9 rounded-lg border border-line px-3">
                </label>
                <label class="flex flex-col gap-1">File (PDF, Office, atau gambar, maks. 10 MB)
                    <input type="file" name="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png" class="rounded-lg border border-line p-1.5">
                </label>
                <div class="text-right sm:col-span-2">
                    <button type="submit" class="h-9 rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Unggah</button>
                </div>
            </form>
        @endif
    </section>
</div>
@endsection
