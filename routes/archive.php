<?php

// Berkas: earlier periods and proker files. HOD only.

use App\Http\Controllers\ArchiveController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:hod'])->prefix('berkas')->name('archive.')->group(function () {
    Route::get('/', [ArchiveController::class, 'index'])->name('index');
    Route::post('/', [ArchiveController::class, 'store'])->name('store');
    // Each call costs money, hence the throttle.
    Route::post('/periode/{term}/rangkuman', [ArchiveController::class, 'summarise'])->whereNumber('term')->middleware('throttle:5,1')->name('summary');
    Route::get('/{document}', [ArchiveController::class, 'download'])->whereNumber('document')->name('download');
    Route::delete('/{document}', [ArchiveController::class, 'destroy'])->whereNumber('document')->name('destroy');
});
