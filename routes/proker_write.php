<?php

// Owned by Sean: Proker creation screen and server-side POST /proker write path.

use App\Http\Controllers\ProkerWriteController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:hod,koor'])->group(function () {
    Route::get('/proker/baru', [ProkerWriteController::class, 'create'])->name('proker.create');
    Route::post('/proker', [ProkerWriteController::class, 'store'])->name('proker.store');
});

Route::middleware('role:hod')->group(function () {
    Route::patch('/proker/{proker}/status', [\App\Http\Controllers\ProkerStatusController::class, 'update'])->name('proker.status.update');
});
