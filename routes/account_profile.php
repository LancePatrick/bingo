<?php

// ACCOUNT_PROFILE_V1523 - registered from routes/web.php; admin + player self-service only.
use App\Http\Controllers\AccountProfileController;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureInitialPasswordChanged;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureActiveAccount::class, EnsureInitialPasswordChanged::class])->group(function () {
    Route::get('/account/profile', [AccountProfileController::class, 'edit'])->name('account.profile');
    Route::post('/account/profile', [AccountProfileController::class, 'updateInfo'])
        ->middleware('throttle:8,1')->name('account.profile.info');
    Route::post('/account/profile/password', [AccountProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')->name('account.profile.password');
});
