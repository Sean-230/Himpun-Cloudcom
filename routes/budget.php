<?php

// Proker budgets (Anggaran). Who may read or write is decided per proker in BudgetController.

use App\Http\Controllers\BudgetController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('anggaran')->name('budget.')->group(function () {
    Route::get('/', [BudgetController::class, 'index'])->name('index');
    Route::get('/{proker}', [BudgetController::class, 'show'])->name('show');
    // Before /{proker}/{entry}, or "batas" would be read as an entry.
    Route::patch('/{proker}/batas', [BudgetController::class, 'limit'])->name('limit');
    Route::post('/{proker}', [BudgetController::class, 'store'])->name('store');
    Route::patch('/{proker}/{entry}', [BudgetController::class, 'update'])->name('update');
    Route::patch('/{proker}/{entry}/status', [BudgetController::class, 'decide'])->name('decide');
    Route::delete('/{proker}/{entry}', [BudgetController::class, 'destroy'])->name('destroy');
});
