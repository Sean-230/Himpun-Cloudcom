<?php

namespace App\Http\Controllers;

use App\Enums\ProkerStatus;
use App\Models\DivisionRequest;
use App\Models\ProkerAssignment;
use App\Models\ProkerMeeting;
use App\Models\Task;
use App\Models\TimelineItem;
use App\Support\Access;

/** Dashboard of a Koordinator or Anggota: only their own divisions and prokers. Read only. */
class HomeController extends Controller
{
    public function index()
    {
        $me = Access::me();

        $assignments = ProkerAssignment::whereHas('membership', fn ($q) => $q->where('user_id', $me['id']))
            ->with(['proker', 'prokerDivision'])
            ->get();
        $divisionIds = $assignments->pluck('proker_division_id')->filter()->values();
        // PJ and HOD Proker follow their whole proker.
        $leadProkerIds = $assignments->whereIn('role', [ProkerAssignment::ROLE_KETUPEL, ProkerAssignment::ROLE_HOD])
            // A finished proker is archived: PJ and HOD Proker no longer follow all of it.
            ->filter(fn ($a) => $a->proker->status !== ProkerStatus::Selesai)->pluck('proker_id')->values();
        $koorMeetingProkerIds = $leadProkerIds->merge($assignments->where('role', ProkerAssignment::ROLE_KOORDINATOR)->pluck('proker_id'));

        $today = today()->toDateString();

        return view('home', [
            'me' => $me,
            'assignments' => $assignments,
            'divisionIds' => $divisionIds,
            'requests' => DivisionRequest::with(['proker', 'fromDivision', 'toDivision'])
                ->where(fn ($q) => $q
                    ->whereIn('from_proker_division_id', $divisionIds)
                    ->orWhereIn('to_proker_division_id', $divisionIds)
                    ->orWhereIn('proker_id', $leadProkerIds))
                ->orderBy('due_on')->orderBy('id')
                ->get(),
            'meetings' => ProkerMeeting::whereHas('proker', fn ($q) => $q->where('status', '!=', ProkerStatus::Selesai->value))
                ->where(fn ($q) => $q
                    ->where(fn ($w) => $w->where('scope', ProkerMeeting::SCOPE_PLENO)->whereIn('proker_id', $assignments->pluck('proker_id')))
                    ->orWhere(fn ($w) => $w->where('scope', ProkerMeeting::SCOPE_KOOR)->whereIn('proker_id', $koorMeetingProkerIds))
                    ->orWhere(fn ($w) => $w->where('scope', ProkerMeeting::SCOPE_DIVISION)->whereIn('proker_division_id', $divisionIds)))
                ->with(['proker', 'prokerDivision'])
                ->get()
                // Senin first; weekday 0 is Minggu.
                ->sortBy(fn (ProkerMeeting $m) => (($m->weekday + 6) % 7).' '.$m->starts_at),
            'tasks' => Task::visibleTo($me)
                ->where('status', '!=', 'done')
                ->with(['proker', 'prokerDivision'])
                // Undated last, the same on SQLite and PostgreSQL.
                ->orderByRaw('due_on IS NULL')->orderBy('due_on')->orderBy('id')
                ->get(),
            'timeline' => TimelineItem::whereHas('proker.term', fn ($q) => $q->where('is_active', true))
                ->where(fn ($q) => $q->whereDate('starts_on', '>=', $today)->orWhereDate('ends_on', '>=', $today))
                ->orderBy('starts_on')->orderBy('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
