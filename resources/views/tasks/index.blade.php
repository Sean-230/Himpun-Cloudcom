@extends('layouts.app')
@section('title', 'To-do — Himpun')

@php use App\Models\Task; @endphp

@section('content')
@include('realtime')
<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-[22px] font-semibold leading-tight">To-do</h1>
        <p class="mt-0.5 text-muted">Daftar tugas per divisi proker. Koordinator mengelola daftar divisinya, HOD dan HOD Proker bisa menambahkan tugas.</p>
    </div>

    <x-flash />

    @if ($divisions->isNotEmpty())
        <form method="POST" action="{{ route('tasks.store') }}" class="grid gap-3 rounded-xl border border-line p-5 sm:grid-cols-2">
            @csrf
            <h2 class="text-base font-semibold sm:col-span-2">Tambah tugas</h2>
            <label class="block sm:col-span-2">
                <span class="block text-[13px] text-muted">Divisi</span>
                <select name="proker_division_id" required class="field mt-1">
                    @foreach ($divisions as $division)
                        <option value="{{ $division->id }}">{{ $division->proker->name }} — {{ $division->name }}</option>
                    @endforeach
                </select>
            </label>
            @include('tasks._fields', ['task' => null])
            <div class="text-right sm:col-span-2">
                <button type="submit" class="h-9 rounded-lg bg-accent px-4 text-[13px] font-medium text-white">Simpan tugas</button>
            </div>
        </form>
    @endif

    @forelse ($groups as $prokerTasks)
        <section class="rounded-xl border border-line p-5">
            <h2 class="text-base font-semibold">{{ $prokerTasks->first()->proker->name }}</h2>

            @foreach ($prokerTasks->groupBy(fn ($t) => $t->prokerDivision?->name ?? 'Umum')->sortKeys() as $divisionName => $divisionTasks)
                <h3 class="mt-4 text-[13px] font-semibold text-muted">{{ $divisionName }}</h3>
                <ul>
                    @foreach ($divisionTasks as $task)
                        @php
                            $leads = $isHod || in_array($task->proker_id, $managed);
                            $canStatus = $isHod || in_array($task->proker_division_id, $writable);
                            $canManage = $leads || ($canStatus && ! $task->from_hod);
                        @endphp
                        <li class="border-b border-line/60 py-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="font-medium">
                                        {{ $task->title }}
                                        @if ($task->from_hod)
                                            <span class="ml-1 rounded-full border border-accent px-2 py-0.5 text-[12px] font-medium text-accent">Tambahan dari HOD</span>
                                        @endif
                                    </p>
                                    @if ($task->description)
                                        <p class="whitespace-pre-line text-[13px] text-muted">{{ $task->description }}</p>
                                    @endif
                                    <p class="text-[13px] text-muted">{{ $task->due_on ? 'Tenggat '.$task->due_on->translatedFormat('d M Y') : 'Tanpa tenggat' }}</p>
                                </div>
                                @if ($canStatus)
                                    <form method="POST" action="{{ route('tasks.status', $task) }}" class="flex items-center gap-2 text-[13px]">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" aria-label="Status {{ $task->title }}" class="field">
                                            @foreach (Task::STATUSES as $value => $label)
                                                <option value="{{ $value }}" @selected($task->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="h-9 rounded-lg border border-line px-4 font-medium hover:bg-black/5">Ubah status</button>
                                    </form>
                                @else
                                    <p class="text-[13px] {{ $task->status === 'done' ? 'text-good' : 'text-muted' }}">{{ Task::STATUSES[$task->status] ?? $task->status }}</p>
                                @endif
                            </div>
                            @if ($canManage)
                                <details class="mt-2 text-[13px]">
                                    <summary class="cursor-pointer text-accent">Ubah atau hapus</summary>
                                    <form method="POST" action="{{ route('tasks.update', $task) }}" class="mt-2 grid gap-3 sm:grid-cols-2">
                                        @csrf
                                        @method('PATCH')
                                        @include('tasks._fields', ['task' => $task])
                                        <div class="text-right sm:col-span-2">
                                            <button type="submit" class="h-9 rounded-lg border border-line px-4 font-medium hover:bg-black/5">Simpan perubahan</button>
                                        </div>
                                    </form>
                                    <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="mt-2 text-right" onsubmit="return confirm('Hapus tugas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-bad hover:underline">Hapus tugas</button>
                                    </form>
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </section>
    @empty
        <p class="text-[13px] text-muted">Belum ada tugas.</p>
    @endforelse
</div>
@endsection
