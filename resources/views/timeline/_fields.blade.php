{{-- Shared by the add and edit forms. $item is null when adding. --}}
<label class="block sm:col-span-2 lg:col-span-1">
    <span class="block text-[13px] text-muted">Judul</span>
    <input type="text" name="title" required maxlength="150" value="{{ $item?->title }}" placeholder="mis. Gladi bersih" class="field mt-1">
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Tanggal mulai</span>
    <input type="date" name="starts_on" required value="{{ $item?->starts_on?->format('Y-m-d') }}" class="field mt-1">
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Tanggal selesai (opsional)</span>
    <input type="date" name="ends_on" value="{{ $item?->ends_on?->format('Y-m-d') }}" class="field mt-1">
</label>
<label class="block sm:col-span-2 lg:col-span-3">
    <span class="block text-[13px] text-muted">Detail (opsional, hanya untuk panitia, HOD, dan Dosen Pembina)</span>
    <textarea name="detail" maxlength="1000" rows="3" class="field mt-1 h-auto py-2">{{ $item?->detail }}</textarea>
</label>
