<nav class="flex gap-1 border-b border-line text-[13px]" aria-label="Menu Dosen Pembina">
    <a href="{{ route('dosen.index') }}" @if ($active === 'periode') aria-current="page" class="border-b-2 border-accent px-3 py-2 font-medium" @else class="border-b-2 border-transparent px-3 py-2 text-muted hover:text-current" @endif>Periode</a>
    <a href="{{ route('dosen.mahasiswa.index') }}" @if ($active === 'mahasiswa') aria-current="page" class="border-b-2 border-accent px-3 py-2 font-medium" @else class="border-b-2 border-transparent px-3 py-2 text-muted hover:text-current" @endif>Daftar Mahasiswa</a>
</nav>
