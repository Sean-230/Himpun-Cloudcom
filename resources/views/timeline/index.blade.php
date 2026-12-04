@extends('layouts.app')
@section('title', 'Timeline — Himpun')

@php
    use App\Models\Task;

    $range = fn ($start, $end) => ! $start
        ? 'Tanggal belum ditentukan'
        : $start->translatedFormat('d M Y').($end && ! $end->isSameDay($start) ? ' – '.$end->translatedFormat('d M Y') : '');
@endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-[22px] font-semibold leading-tight">Timeline</h1>
        <p class="mt-0.5 text-muted">Jadwal proker periode aktif. Detail agenda hanya terlihat oleh panitia proker, HOD, dan Dosen Pembina.</p>
    </div>

    <x-flash />

    @forelse ($prokers as $proker)
        @php
            $isAssigned = $assigned->has($proker->id);
            // A finished proker is archived: its committee no longer reads the detail.
            $showDetail = $isHod || $isDosen || ($isAssigned && $proker->status !== \App\Enums\ProkerStatus::Selesai);
            $canManage = $isHod || $managed->has($proker->id);
        @endphp
        <section class="rounded-xl border border-line p-5">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base font-semibold">
                    {{-- Same rule as ProkerAccess::canSee. --}}
                    @if ($isHod || $isAssigned)
                        <a href="{{ route('proker.show', $proker) }}" class="text-accent hover:underline">{{ $proker->name }}</a>
                    @else
                        {{ $proker->name }}
                    @endif
                </h2>
                <span class="rounded-full px-2 py-0.5 text-[13px] {{ $proker->status->pillClass() }}">{{ $proker->status->label() }}</span>
            </div>
            <p class="mt-0.5 text-[13px] text-muted">{{ $range($proker->starts_on, $proker->ends_on) }}</p>

            <ul class="mt-2">
                @forelse ($proker->timelineItems as $item)
                    <li class="border-b border-line/60 py-3">
                        <p class="font-medium">{{ $item->title }}</p>
                        <p class="text-[13px] text-muted">{{ $range($item->starts_on, $item->ends_on) }}</p>
                        @if ($showDetail && $item->detail)
                            <p class="mt-1 whitespace-pre-line text-[13px]">{{ $item->detail }}</p>
                        @endif
                        @if ($canManage)
                            <details class="mt-2 text-[13px]">
                                <summary class="cursor-pointer text-accent">Ubah atau hapus</summary>
                                <form method="POST" action="{{ route('timeline.update', [$proker, $item]) }}" class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    @csrf
                                    @method('PATCH')
                                    @include('timeline._fields', ['item' => $item])
                                    <div class="text-right sm:col-span-2 lg:col-span-3">
                                        <button type="submit" class="h-9 rounded-lg border border-line px-4 font-medium hover:bg-black/5">Simpan perubahan</button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('timeline.destroy', [$proker, $item]) }}" class="mt-2 text-right" onsubmit="return confirm('Hapus agenda ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-bad hover:underline">Hapus agenda</button>
                                </form>
                            </details>
                        @endif
                    </li>
                @empty
                    <li class="py-2 text-[13px] text-muted">Belum ada agenda.</li>
                @endforelse
            </ul>

            @if ($tasks->has($proker->id))
                <h3 class="mt-4 text-[13px] font-semibold text-muted">To-do per tanggal</h3>
                <ul>
                    @foreach ($tasks[$proker->id] as $task)
                        <li class="border-b border-line/60 py-2 text-[13px]">
                            <span class="tabular-nums">{{ $task->due_on?->translatedFormat('d M Y') ?? 'Tanpa tanggal' }}</span>
                            · <span class="font-medium">{{ $task->title }}</span>
                            <span class="text-muted">· {{ $task->prokerDivision?->name ?? 'Umum' }} · {{ Task::STATUSES[$task->status] ?? $task->status }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($canManage)
                <details class="mt-3 text-[13px]">
                    <summary class="cursor-pointer text-accent">Tambah agenda</summary>
                    <form method="POST" action="{{ route('timeline.store', $proker) }}" class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @csrf
                        @include('timeline._fields', ['item' => null])
                        <div class="text-right sm:col-span-2 lg:col-span-3">
                            <button type="submit" class="h-9 rounded-lg bg-accent px-4 font-medium text-white">Simpan agenda</button>
                        </div>
                    </form>
                </details>
            @endif
        </section>
    @empty
        <p class="text-muted">Belum ada proker pada periode aktif.</p>
    @endforelse
</div>
@endsection
