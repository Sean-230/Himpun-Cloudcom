<?php

use App\Http\Controllers\DivisionRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/request-divisi', [DivisionRequestController::class, 'index'])->middleware('auth')->name('request.index');
Route::post('/request-divisi', [DivisionRequestController::class, 'store'])->middleware('auth')->name('request.store');
Route::patch('/request-divisi/{divisionRequest}/status', [DivisionRequestController::class, 'updateStatus'])->middleware('auth')->name('request.update-status');

