{{-- Vacancy fields shared by create and edit. $vacancy is null when creating. --}}
<label class="block">
    <span class="block text-[13px] text-muted">Judul lowongan</span>
    <input type="text" name="title" required maxlength="120" value="{{ $vacancy?->title }}" class="field mt-1" placeholder="mis. Staff dokumentasi">
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Kuota</span>
    <input type="number" name="quota" required min="1" max="500" value="{{ $vacancy?->quota ?? 1 }}" class="field mt-1">
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Tutup tanggal (opsional)</span>
    <input type="date" name="closes_at" value="{{ $vacancy?->closes_at?->format('Y-m-d') }}" class="field mt-1">
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Status</span>
    <select name="status" class="field mt-1">
        @foreach (\App\Models\OprecVacancy::STATUSES as $value => $label)
            <option value="{{ $value }}" @selected(($vacancy?->status ?? 'open') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</label>
<label class="block sm:col-span-2">
    <span class="block text-[13px] text-muted">Persyaratan (opsional)</span>
    <input type="text" name="requirements" maxlength="1000" value="{{ $vacancy?->requirements }}" class="field mt-1">
</label>
