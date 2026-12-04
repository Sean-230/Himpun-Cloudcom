@extends('layouts.app')
@section('title', 'Proker — Himpun')

@php
    use App\Support\Access;
    use App\Support\ProkerAccess;
    use App\Models\User;

    // $prokers is already filtered for this role (via ProkerAccess::listFor); $me is the acting person.
    $own = in_array($me['role'], ['koor', 'anggota'], true);
    $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');
    $tgl = fn ($d) => $d ? $d->format('d M Y') : '-';
    $left = function ($d) {
        if (! $d) {
            return '-';
        }
        $days = (int) today()->diffInDays($d);

        return match (true) {
            $days < 0 => 'sudah lewat',
            $days === 0 => 'hari ini',
            default => $days.' hari lagi',
        };
    };
    
    $pill = [
        'Berjalan' => 'bg-[#e6f4ec] text-good',
        'Pembentukan panitia' => 'bg-[#fbf0dc] text-warn',
        'LPJ' => 'bg-[#e8f0f7] text-actual',
        'Usulan' => 'bg-black/5 text-muted',
        'Selesai' => 'bg-black/5 text-muted',
    ];

    $user = User::where('name', $me['name'])->first();

    [$title, $subtitle, $empty] = match ($me['role']) {
        'hod' => ['Proker', 'Yang sedang berjalan · '.$prokers->count().' proker', 'Belum ada proker yang sedang berjalan.'],
        default => ['Proker saya', 'Yang kamu ikuti · '.$prokers->count().' proker', 'Kamu belum terdaftar di proker mana pun.'],
    };
@endphp

@section('content')
@include('realtime')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-[22px] font-semibold leading-tight">{{ $title }}</h1>
        <p class="mt-0.5 text-muted">{{ $subtitle }}</p>
    </div>
    @if (in_array($me['role'], ['hod', 'koor']))
        <a href="{{ route('proker.create') }}" class="inline-flex h-9 items-center rounded-[10px] bg-accent px-4 font-medium text-white">Buat proker</a>
    @endif
</div>

@if ($prokers->isEmpty())
    <p class="mt-6 rounded-xl border border-line p-5 text-muted">{!! $empty !!}</p>
@else
    <div class="mt-6 overflow-x-auto rounded-xl border border-line">
        <table class="w-full {{ $own ? 'min-w-[640px]' : 'min-w-[760px]' }} text-left">
            <thead class="text-[13px] text-muted">
                <tr>
                    <th class="px-5 py-3 font-normal">Proker</th>
                    @if ($own)
                        <th class="py-3 pr-4 font-normal">Peran kamu</th>
                        <th class="py-3 pr-4 font-normal">Hari-H</th>
                        <th class="py-3 pr-4 font-normal">Status</th>
                    @else
                        <th class="py-3 pr-4 font-normal">Hari-H</th>
                        <th class="py-3 pr-4 font-normal">Panitia</th>
                    @endif
                </tr>
            </thead>
            @foreach ($prokers as $p)
                <tbody class="border-t border-line align-top">
                    <tr>
                        <td class="px-5 py-4">
                            <a href="{{ route('proker.show', $p->id) }}" class="font-medium hover:underline">{{ $p->name }}</a>
                        </td>
                        @if ($own)
                            <td class="py-4 pr-4">{{ ProkerAccess::roleLabel($p, $user) }}</td>
                            <td class="whitespace-nowrap py-4 pr-4 tabular-nums">
                                {{ $tgl($p->starts_on) }}
                                <p class="text-[13px] text-muted">{{ $left($p->starts_on) }}</p>
                            </td>
                            <td class="py-4 pr-4"><span class="whitespace-nowrap rounded-full px-2 py-0.5 text-[13px] {{ $pill[$p->status->value] ?? 'bg-black/5' }}">{{ $p->status->label() }}</span></td>
                        @else
                            <td class="whitespace-nowrap py-4 pr-4 tabular-nums">
                                {{ $tgl($p->starts_on) }}
                                <p class="text-[13px] text-muted">{{ $left($p->starts_on) }}</p>
                            </td>
                            <td class="py-4 pr-4">
                                {{ $p->assignments->count() }} orang
                            </td>
                        @endif
                    </tr>
                </tbody>
            @endforeach
        </table>
    </div>
@endif

@if ($finished->isNotEmpty())
    <h2 class="mt-8 text-base font-semibold">Proker selesai · {{ $finished->count() }}</h2>
    <p class="mt-0.5 text-[13px] text-muted">Buka proker untuk membuat rangkuman dan evaluasi AI.</p>
    <div class="mt-3 overflow-x-auto rounded-xl border border-line">
        <table class="w-full min-w-[640px] text-left">
            <thead class="text-[13px] text-muted">
                <tr>
                    <th class="px-5 py-3 font-normal">Proker</th>
                    <th class="py-3 pr-4 font-normal">Periode</th>
                    <th class="py-3 pr-4 font-normal">Hari-H</th>
                    <th class="py-3 pr-4 font-normal">Panitia</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($finished as $p)
                    <tr class="border-t border-line">
                        <td class="px-5 py-4"><a href="{{ route('proker.show', $p->id) }}" class="font-medium hover:underline">{{ $p->name }}</a></td>
                        <td class="py-4 pr-4">{{ $p->term->name }}</td>
                        <td class="whitespace-nowrap py-4 pr-4 tabular-nums">{{ $tgl($p->starts_on) }}</td>
                        <td class="py-4 pr-4">{{ $p->assignments_count }} orang</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection