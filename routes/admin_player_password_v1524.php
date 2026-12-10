<?php

// BINGO_V1524_ADMIN_PLAYER_PASSWORD - admin-only, with CSRF and rate limiting.
use App\Http\Controllers\AdminPlayerPasswordController;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureInitialPasswordChanged;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureActiveAccount::class, EnsureInitialPasswordChanged::class])
    ->post('/dashboard/players/{user}/password', [AdminPlayerPasswordController::class, 'update'])
    ->whereNumber('user')
    ->middleware('throttle:6,1')
    ->name('admin.players.password');
