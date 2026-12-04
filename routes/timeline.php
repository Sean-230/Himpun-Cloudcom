<?php

// Event timeline: everyone reads, HOD and the proker's HOD Proker write, detail only for people assigned to the proker.

use App\Http\Controllers\TimelineController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('timeline')->name('timeline.')->group(function () {
    Route::get('/', [TimelineController::class, 'index'])->name('index');
    Route::post('/{proker}', [TimelineController::class, 'store'])->name('store');
    Route::patch('/{proker}/{item}', [TimelineController::class, 'update'])->name('update');
    Route::delete('/{proker}/{item}', [TimelineController::class, 'destroy'])->name('destroy');
});
