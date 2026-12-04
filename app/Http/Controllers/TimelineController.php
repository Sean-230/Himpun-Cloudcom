<?php

namespace App\Http\Controllers;

use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\Task;
use App\Models\TimelineItem;
use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Http\Request;

/** Event timeline. Everyone reads names and dates, HOD and the proker's HOD Proker write. */
class TimelineController extends Controller
{
    public function index()
    {
        $me = Access::me();

        return view('timeline.index', [
            'prokers' => Proker::whereHas('term', fn ($q) => $q->where('is_active', true))
                ->with(['timelineItems' => fn ($q) => $q->orderBy('starts_on')->orderBy('id')])
                // SQLite and PostgreSQL disagree on where NULL sorts, so undated prokers are pushed last.
                ->orderByRaw('starts_on IS NULL')->orderBy('starts_on')->orderBy('id')
                ->get(),
            // Resolved once here: ProkerAccess::canSee would query per proker.
            'assigned' => ProkerAssignment::whereHas('membership', fn ($q) => $q->where('user_id', $me['id']))
                ->pluck('proker_id')->flip(),
            'managed' => ProkerAccess::hodProkerIds($me)->flip(),
            // Empty for anyone without a committee role, Dosen Pembina included.
            'tasks' => Task::visibleTo($me)
                ->with('prokerDivision')
                ->orderByRaw('due_on IS NULL')->orderBy('due_on')->orderBy('id')
                ->get()
                ->groupBy('proker_id'),
            'isHod' => $me['role'] === 'hod',
            'isDosen' => $me['role'] === 'dosen',
        ]);
    }

    public function store(Request $request, Proker $proker)
    {
        $this->authorizeManage($proker);

        $proker->timelineItems()->create($this->validated($request));

        return redirect()->route('timeline.index')->with('success', 'Agenda ditambahkan.');
    }

    public function update(Request $request, Proker $proker, TimelineItem $item)
    {
        $this->authorizeManage($proker);
        abort_if((int) $item->proker_id !== $proker->id, 404);

        $item->update($this->validated($request));

        return redirect()->route('timeline.index')->with('success', 'Agenda diperbarui.');
    }

    public function destroy(Proker $proker, TimelineItem $item)
    {
        $this->authorizeManage($proker);
        abort_if((int) $item->proker_id !== $proker->id, 404);

        $item->delete();

        return redirect()->route('timeline.index')->with('success', 'Agenda dihapus.');
    }

    private function authorizeManage(Proker $proker): void
    {
        abort_unless(ProkerAccess::canManage(Access::me(), $proker), 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'detail' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
