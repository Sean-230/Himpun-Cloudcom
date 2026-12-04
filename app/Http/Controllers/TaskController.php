<?php

namespace App\Http\Controllers;

use App\Enums\ProkerStatus;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\Task;
use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Division to-do lists. The division's Koordinator writes, HOD writes anywhere, HOD Proker in their proker, members read. */
class TaskController extends Controller
{
    public function index()
    {
        $me = Access::me();
        abort_unless(Access::is('hod', 'koor', 'anggota'), 403);

        $tasks = Task::visibleTo($me)
            ->with(['proker', 'prokerDivision'])
            ->orderByRaw('due_on IS NULL')->orderBy('due_on')->orderBy('id')
            ->get();

        $divisions = $this->writableDivisions($me)->with('proker')->get()
            ->sortBy(fn (ProkerDivision $d) => $d->proker->name.' '.$d->name);

        return view('tasks.index', [
            'groups' => $tasks->sortBy(fn (Task $t) => $t->proker->name)->groupBy('proker_id'),
            'divisions' => $divisions,
            'writable' => $divisions->pluck('id')->all(),
            'isHod' => $me['role'] === 'hod',
            'managed' => ProkerAccess::hodProkerIds($me)->all(),
        ]);
    }

    public function store(Request $request)
    {
        $me = Access::me();
        abort_unless(Access::is('hod', 'koor', 'anggota'), 403);

        $data = $this->validated($request);
        $divisionId = $request->validate(['proker_division_id' => ['required', 'integer']])['proker_division_id'];
        $division = $this->writableDivisions($me)->with('proker')->find($divisionId);
        abort_unless($division, 403);

        Task::create($data + [
            'proker_id' => $division->proker_id,
            'proker_division_id' => $division->id,
            'created_by' => ProkerAssignment::where('proker_id', $division->proker_id)
                ->whereHas('membership', fn ($q) => $q->where('user_id', $me['id']))
                ->value('id'),
            'from_hod' => ProkerAccess::canManage($me, $division->proker),
        ]);

        return redirect()->route('tasks.index')->with('success', 'Tugas ditambahkan.');
    }

    public function update(Request $request, Task $task)
    {
        $this->authorizeWrite($task);

        $task->update($this->validated($request));

        return redirect()->route('tasks.index')->with('success', 'Tugas diperbarui.');
    }

    public function status(Request $request, Task $task)
    {
        $this->authorizeWrite($task, statusOnly: true);

        $task->update($request->validate(['status' => ['required', Rule::in(array_keys(Task::STATUSES))]]));

        return redirect()->route('tasks.index')->with('success', 'Status tugas diperbarui.');
    }

    public function destroy(Task $task)
    {
        $this->authorizeWrite($task);

        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Tugas dihapus.');
    }

    /** Divisions this user may add to: HOD every one of the active period, others those they coordinate or are HOD Proker over. */
    private function writableDivisions(array $me): Builder
    {
        if ($me['role'] === 'hod') {
            return ProkerDivision::whereHas('proker.term', fn ($q) => $q->where('is_active', true));
        }

        // Grouped, so a later find() or whereKey() is not swallowed by the OR. A finished proker is read only.
        return ProkerDivision::whereHas('proker', fn ($p) => $p->where('status', '!=', ProkerStatus::Selesai->value))->where(fn ($d) => $d
            ->whereHas('assignments', fn ($q) => $q
                ->where('role', ProkerAssignment::ROLE_KOORDINATOR)
                ->whereHas('membership', fn ($m) => $m->where('user_id', $me['id'])))
            ->orWhereIn('proker_id', ProkerAccess::hodProkerIds($me)));
    }

    private function authorizeWrite(Task $task, bool $statusOnly = false): void
    {
        $me = Access::me();
        abort_unless(Access::is('hod', 'koor', 'anggota'), 403);

        if (ProkerAccess::canManage($me, $task->proker)) {
            return;
        }

        abort_unless($this->writableDivisions($me)->whereKey($task->proker_division_id)->exists(), 403);
        // A Koordinator moves HOD's to-dos along but cannot rewrite or remove them.
        abort_if($task->from_hod && ! $statusOnly, 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'due_on' => ['required', 'date'],
            'status' => ['sometimes', 'required', Rule::in(array_keys(Task::STATUSES))],
        ]);
    }
}
