<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Support\Access;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';
require __DIR__.'/dosen.php';

// HOD sees the full summary; koordinator and anggota see their own work.
Route::get('/dashboard', function () {
    $me = Access::me();

    return match ($me['role']) {
        'hod' => app(DashboardController::class)->hod(),
        'dosen' => redirect()->route('dosen.index'),
        default => app(HomeController::class)->index(),
    };
})->middleware('auth')->name('dashboard');

require __DIR__.'/proker_write.php';
require __DIR__.'/proker_read.php';
require __DIR__.'/ai.php';
require __DIR__.'/request.php';
require __DIR__.'/budget.php';
require __DIR__.'/programs.php';
require __DIR__.'/timeline.php';
require __DIR__.'/tasks.php';
require __DIR__.'/archive.php';
