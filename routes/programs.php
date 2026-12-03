<?php

// Own account, open recruitment and the internship programme.

use App\Http\Controllers\AccountController;
use App\Http\Controllers\InternshipController;
use App\Http\Controllers\OprecController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/akun', [AccountController::class, 'show'])->name('account.show');

    // Who may do what is checked in the controller.
    Route::prefix('oprec')->name('oprec.')->group(function () {
        Route::get('/', [OprecController::class, 'index'])->name('index');
        Route::post('/', [OprecController::class, 'store'])->name('store');
        Route::get('/{vacancy}', [OprecController::class, 'show'])->name('show');
        Route::patch('/{vacancy}', [OprecController::class, 'update'])->name('update');
        Route::post('/{vacancy}/lamar', [OprecController::class, 'apply'])->name('apply');
        Route::post('/{vacancy}/anggota', [OprecController::class, 'addMember'])->name('member');
        Route::patch('/{vacancy}/pelamar/{applicant}', [OprecController::class, 'decide'])->name('decide');
    });
});

Route::middleware(['auth', 'role:hod'])->prefix('internship')->name('internship.')->group(function () {
    Route::get('/', [InternshipController::class, 'index'])->name('index');
    Route::post('/', [InternshipController::class, 'store'])->name('store');
    Route::patch('/nama', [InternshipController::class, 'rename'])->name('rename');
    Route::patch('/{intern}', [InternshipController::class, 'update'])->name('update');
});
