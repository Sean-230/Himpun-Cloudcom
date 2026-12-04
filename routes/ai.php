<?php

// Owned by Sean: AI integration endpoints (Task 2.6).

use App\Models\Proker;
use App\Services\Ai\ProkerSummary;
use App\Support\Access;
use Illuminate\Support\Facades\Route;

// Each call costs money, hence the throttle.
Route::post('/proker/{proker}/ringkasan', function (Proker $proker, ProkerSummary $ai) {
    // Only the Student Union HOD reads or creates AI text.
    abort_unless(Access::is('hod'), 403);
    abort_unless(filled(config('services.gemini.key')), 404);

    try {
        return back()->with('ai_summary', $ai->summarise($proker));
    } catch (RuntimeException $e) {
        return back()->with('ai_error', $e->getMessage());
    }
})->middleware(['auth', 'throttle:5,1'])->name('proker.summary');
