{{-- Shared by the add and edit forms. $entry is null when adding; $uid keeps ids unique. --}}
@php use App\Models\BudgetEntry; @endphp
<label class="block">
    <span class="block text-[13px] text-muted">Rencana / realisasi</span>
    <select name="kind" class="field mt-1">
        @foreach (BudgetEntry::KINDS as $value => $label)
            <option value="{{ $value }}" @selected(($entry?->kind ?? 'actual') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Jenis</span>
    <select name="type" class="field mt-1">
        @foreach (BudgetEntry::TYPES as $value => $label)
            <option value="{{ $value }}" @selected(($entry?->type ?? 'expense') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Divisi</span>
    <select name="proker_division_id" class="field mt-1">
        <option value="">Umum</option>
        @foreach ($proker->divisions as $division)
            <option value="{{ $division->id }}" @selected($entry?->proker_division_id === $division->id)>{{ $division->name }}</option>
        @endforeach
    </select>
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Kategori</span>
    <input type="text" name="category" required maxlength="80" value="{{ $entry?->category }}" placeholder="mis. Konsumsi" class="field mt-1">
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Jumlah (Rp)</span>
    <input type="number" name="amount" required min="1" step="1" inputmode="numeric" value="{{ $entry?->amount }}" placeholder="150000" class="field mt-1">
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Tanggal</span>
    <input type="date" name="entry_date" value="{{ $entry?->entry_date?->format('Y-m-d') }}" class="field mt-1">
</label>
<label class="block sm:col-span-2 lg:col-span-3">
    <span class="block text-[13px] text-muted">Keterangan (opsional)</span>
    <input type="text" name="description" maxlength="200" value="{{ $entry?->description }}" class="field mt-1">
</label>
