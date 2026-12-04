{{-- Shared by the add and edit forms. $task is null when adding. --}}
@php use App\Models\Task; @endphp
<label class="block sm:col-span-2">
    <span class="block text-[13px] text-muted">Judul</span>
    <input type="text" name="title" required maxlength="150" value="{{ $task?->title }}" class="field mt-1">
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Tenggat</span>
    <input type="date" name="due_on" required value="{{ $task?->due_on?->format('Y-m-d') }}" class="field mt-1">
</label>
<label class="block">
    <span class="block text-[13px] text-muted">Status</span>
    <select name="status" class="field mt-1">
        @foreach (Task::STATUSES as $value => $label)
            <option value="{{ $value }}" @selected(($task?->status ?? 'todo') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</label>
<label class="block sm:col-span-2">
    <span class="block text-[13px] text-muted">Keterangan (opsional)</span>
    <textarea name="description" rows="2" maxlength="1000" class="field mt-1">{{ $task?->description }}</textarea>
</label>
