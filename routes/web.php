<?php

use App\Http\Controllers\DashboardController;
use App\Support\Access;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';
require __DIR__.'/dosen.php';

// HOD sees the full summary, a PJ a short one, koordinator and anggota go straight to their prokers.
Route::get('/dashboard', function () {
    $me = Access::me();

    return match ($me['role']) {
        'hod' => app(DashboardController::class)->hod(),
        'pj' => view('dashboard-pj', ['prokers' => Access::listFor($me)]),
        'dosen' => redirect()->route('dosen.index'),
        default => redirect()->route('proker.index'),
    };
})->middleware('auth')->name('dashboard');

require __DIR__.'/proker_write.php';
require __DIR__.'/proker_read.php';
require __DIR__.'/ai.php';
require __DIR__.'/request.php';
