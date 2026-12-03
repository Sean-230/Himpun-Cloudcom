<?php

use App\Http\Controllers\DosenPeriodController;
use Illuminate\Support\Facades\Route;

// Dosen Pembina pages. Each controller action re-checks that the term/division/membership belongs to the dosen's organisation.
Route::middleware(['auth', 'role:dosen'])->prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/', [DosenPeriodController::class, 'index'])->name('index');
    Route::post('/periode', [DosenPeriodController::class, 'store'])->name('periode.store');
    Route::post('/periode/{term}/aktif', [DosenPeriodController::class, 'activate'])->name('periode.activate');
    Route::post('/periode/{term}/divisi', [DosenPeriodController::class, 'storeDivision'])->name('divisi.store');
    Route::patch('/periode/{term}/divisi/{division}', [DosenPeriodController::class, 'updateDivision'])->name('divisi.update');
    Route::delete('/periode/{term}/divisi/{division}', [DosenPeriodController::class, 'destroyDivision'])->name('divisi.destroy');
    Route::post('/periode/{term}/mahasiswa', [DosenPeriodController::class, 'storeStudent'])->name('mahasiswa.store');
    Route::post('/periode/{term}/mahasiswa/bawa', [DosenPeriodController::class, 'carryStudent'])->name('mahasiswa.carry');
    Route::delete('/periode/{term}/keanggotaan/{membership}', [DosenPeriodController::class, 'destroyMembership'])->name('keanggotaan.destroy');
});
