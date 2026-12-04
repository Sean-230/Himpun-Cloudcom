<?php

use App\Enums\ProkerStatus;
use App\Http\Controllers\ProkerAssignmentController;
use App\Http\Controllers\ProkerDetailController;
use App\Http\Controllers\ProkerStatusController;
use App\Models\Membership;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\Task;
use App\Models\Term;
use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/proker', function () {
        $me = Access::me();
        $prokers = ProkerAccess::listFor($me);

        // Finished prokers of every period, for the Student Union HOD.
        $finished = $me['role'] === 'hod'
            ? Proker::with('term')->withCount('assignments')
                ->whereHas('term', fn ($q) => $q->whereIn('organisation_id', Term::where('is_active', true)->select('organisation_id')))
                ->where('status', ProkerStatus::Selesai)->orderByDesc('starts_on')->get()
            : collect();

        return view('proker.index', compact('prokers', 'finished', 'me'));
    })->name('proker.index');

    Route::get('/proker/{id}', function (int $id) {
        $proker = Proker::find($id) ?? abort(404);

        $me = Access::me();
        abort_unless(ProkerAccess::canSee($me, $proker), 403);

        // A finished proker is an archive: everyone but HOD gets only their own division, and the full page is never loaded.
        if ($proker->status === ProkerStatus::Selesai && $me['role'] !== 'hod') {
            $mine = $proker->assignments()->whereHas('membership', fn ($q) => $q->where('user_id', $me['id']))->first();
            $division = $mine?->proker_division_id
                ? ProkerDivision::with('jobdescs')->withCount('assignments')->find($mine->proker_division_id)
                : null;

            return view('proker.archived', [
                'proker' => $proker->load('term'),
                'role' => ProkerAccess::roleLabel($proker, Auth::user()),
                'division' => $division,
                'tasks' => $division ? Task::where('proker_division_id', $division->id)->pluck('status') : collect(),
            ]);
        }

        $proker->load([
            'divisions.jobdescs',
            'divisions.assignments.membership.user',
            'assignments.membership.user',
            'meetings',
        ]);

        $members = Membership::with('user')
            ->where('organisation_id', $proker->organisation_id)->where('term_id', $proker->term_id)->where('status', 'active')
            ->get()
            ->map(fn ($m) => ['id' => $m->id, 'name' => $m->user->name])
            ->values();

        return view('proker.show', [
            'proker' => $proker,
            'canEdit' => Access::is('hod'),
            'canMeet' => ProkerAccess::canManage($me, $proker),
            // Who may be appointed HOD Proker: this term's members without another role here.
            'hodCandidates' => Access::is('hod')
                ? Membership::with('user')
                    ->where('organisation_id', $proker->organisation_id)->where('term_id', $proker->term_id)->where('status', 'active')
                    ->whereNotIn('id', $proker->assignments->where('role', '!=', ProkerAssignment::ROLE_HOD)->pluck('membership_id'))
                    ->get()->sortBy(fn ($m) => $m->user->name)
                : collect(),
            // Likewise for PJ.
            'ketupelCandidates' => Access::is('hod')
                ? Membership::with('user')
                    ->where('organisation_id', $proker->organisation_id)->where('term_id', $proker->term_id)->where('status', 'active')
                    ->whereNotIn('id', $proker->assignments->where('role', '!=', ProkerAssignment::ROLE_KETUPEL)->pluck('membership_id'))
                    ->get()->sortBy(fn ($m) => $m->user->name)
                : collect(),
            'me' => $me,
            'members' => $members,
        ]);
    })->whereNumber('id')->name('proker.show');

    // Student Union HOD or the proker's HOD Proker, checked in the controller.
    Route::post('/proker/{proker}/meeting', [ProkerDetailController::class, 'storeMeeting'])->name('proker.meeting.store');
    Route::delete('/proker/{proker}/meeting/{meeting}', [ProkerDetailController::class, 'destroyMeeting'])->name('proker.meeting.destroy');

    // Jobdesc, committee and status (HOD only, enforced in controller -> 403 otherwise).
    Route::middleware('role:hod')->group(function () {
        Route::post('/proker/{proker}/assignments', [ProkerAssignmentController::class, 'store'])->name('proker.assignments.store');
        Route::post('/proker/{proker}/jobdesc/{jobdesc}', [ProkerDetailController::class, 'toggleJobdesc'])->name('proker.jobdesc.toggle');
        Route::post('/proker/{proker}/division/{division}/jobdesc', [ProkerDetailController::class, 'storeJobdesc'])->name('proker.jobdesc.store');
        Route::delete('/proker/{proker}/jobdesc/{jobdesc}', [ProkerDetailController::class, 'destroyJobdesc'])->name('proker.jobdesc.destroy');
        Route::put('/proker/{proker}/ketupel', [ProkerAssignmentController::class, 'setKetupel'])->name('proker.ketupel.update');
        Route::put('/proker/{proker}/hod', [ProkerAssignmentController::class, 'setHod'])->name('proker.hod.update');
        Route::patch('/proker/{proker}/status', [ProkerStatusController::class, 'update'])->name('proker.status.update');
    });
});
