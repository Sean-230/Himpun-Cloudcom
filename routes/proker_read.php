<?php

use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/proker', function () {
        $me = Access::me();
        $prokers = ProkerAccess::listFor($me);

        return view('proker.index', compact('prokers', 'me'));
    })->name('proker.index');

    Route::get('/proker/{id}', function (int $id) {
        $organisation = \App\Models\Organisation::first();
        $proker = \App\Models\Proker::with([
            'divisions.jobdescs',
            'divisions.assignments.membership.user',
            'assignments.membership.user',
            'meetings'
        ])->find($id) ?? abort(404);
        
        $me = Access::me();
        abort_unless(ProkerAccess::canSee($me, $proker), 403);

        $members = \App\Models\Membership::with('user')
            ->where('status', 'active')
            ->get()
            ->map(fn($m) => ['id' => $m->id, 'name' => $m->user->name])
            ->values();

        return view('proker.show', [
            'proker' => $proker,
            'canEdit' => Access::is('hod'),
            'me' => $me,
            'members' => $members
        ]);
    })->whereNumber('id')->name('proker.show');

    // Jobdesc & meeting CRUD (HOD only, enforced in controller -> 403 otherwise).
    Route::middleware('role:hod')->group(function () {
        Route::post('/proker/{proker}/assignments', [\App\Http\Controllers\ProkerAssignmentController::class, 'store'])->name('proker.assignments.store');
        Route::post('/proker/{proker}/jobdesc/{jobdesc}', [\App\Http\Controllers\ProkerDetailController::class, 'toggleJobdesc'])->name('proker.jobdesc.toggle');
        Route::post('/proker/{proker}/division/{division}/jobdesc', [\App\Http\Controllers\ProkerDetailController::class, 'storeJobdesc'])->name('proker.jobdesc.store');
        Route::delete('/proker/{proker}/jobdesc/{jobdesc}', [\App\Http\Controllers\ProkerDetailController::class, 'destroyJobdesc'])->name('proker.jobdesc.destroy');
        Route::post('/proker/{proker}/meeting', [\App\Http\Controllers\ProkerDetailController::class, 'storeMeeting'])->name('proker.meeting.store');
        Route::delete('/proker/{proker}/meeting/{meeting}', [\App\Http\Controllers\ProkerDetailController::class, 'destroyMeeting'])->name('proker.meeting.destroy');
        Route::patch('/proker/{proker}/status', [\App\Http\Controllers\ProkerStatusController::class, 'update'])->name('proker.status.update');
    });
});