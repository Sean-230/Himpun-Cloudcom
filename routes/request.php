<?php

use App\Http\Controllers\DivisionRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/request-divisi', [DivisionRequestController::class, 'index'])->name('request.index');
    Route::post('/request-divisi', [DivisionRequestController::class, 'store'])->name('request.store');
    Route::patch('/request-divisi/{divisionRequest}/status', [DivisionRequestController::class, 'updateStatus'])->name('request.update-status');
});
