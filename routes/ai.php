<?php

// Owned by Sean: AI integration endpoints (Task 2.6).

use App\Models\Proker;
use App\Services\Ai\ProkerSummary;
use App\Support\Access;
use App\Support\ProkerAccess;
use Illuminate\Support\Facades\Route;

// Each call costs money, hence the throttle.
Route::post('/proker/{proker}/ringkasan', function (Proker $proker, ProkerSummary $ai) {
    abort_unless(ProkerAccess::canSee(Access::me(), $proker), 403);
    abort_unless(filled(config('services.gemini.key')), 404);

    try {
        return back()->with('ai_summary', $ai->summarise($proker, ProkerAccess::canSeeBudget(Access::me(), $proker)));
    } catch (RuntimeException $e) {
        return back()->with('ai_error', $e->getMessage());
    }
})->middleware(['auth', 'throttle:5,1'])->name('proker.summary');
