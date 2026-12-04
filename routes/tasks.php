<?php

// Division to-do lists. Who may write is decided per division in TaskController.

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('todo')->name('tasks.')->group(function () {
    Route::get('/', [TaskController::class, 'index'])->name('index');
    Route::post('/', [TaskController::class, 'store'])->name('store');
    Route::patch('/{task}', [TaskController::class, 'update'])->name('update');
    Route::patch('/{task}/status', [TaskController::class, 'status'])->name('status');
    Route::delete('/{task}', [TaskController::class, 'destroy'])->name('destroy');
});
