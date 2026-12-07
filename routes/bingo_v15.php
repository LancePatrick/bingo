<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\BingoV15SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', \App\Http\Middleware\EnsureActiveAccount::class, \App\Http\Middleware\EnsureInitialPasswordChanged::class])->group(function (): void {
    Route::get('/dashboard/bingo-v15-settings', [BingoV15SettingsController::class, 'index'])
        ->name('bingo.v15.settings');
    Route::get('/dashboard/bingo-pool-report', \App\Http\Controllers\Admin\BingoV15PoolReportController::class)
        ->name('bingo.v15.pool.report');
    Route::post('/dashboard/bingo-v15-settings', [BingoV15SettingsController::class, 'update'])
        ->name('bingo.v15.settings.update');
});
