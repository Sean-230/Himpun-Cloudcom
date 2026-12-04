<?php

// Owned by Sean: Proker creation screen and server-side POST /proker write path.

use App\Http\Controllers\ProkerWriteController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:hod'])->group(function () {
    Route::get('/proker/baru', [ProkerWriteController::class, 'create'])->name('proker.create');
    Route::post('/proker', [ProkerWriteController::class, 'store'])->name('proker.store');
    Route::patch('/proker/{proker}', [ProkerWriteController::class, 'update'])->whereNumber('proker')->name('proker.update');
});
