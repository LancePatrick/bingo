<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ControlController;
use App\Http\Middleware\EnsureInitialPasswordChanged;
use Illuminate\Support\Facades\Route;
Route::redirect('/login','/auth')->name('login');
Route::middleware('guest')->group(function(){
    Route::get('/auth',[AuthController::class,'form']);
    Route::post('/login',[AuthController::class,'login'])->middleware('throttle:8,1');
    Route::get('/register',[AuthController::class,'form']);
    Route::post('/register',[AuthController::class,'register'])->middleware('throttle:6,1');
});
Route::middleware('auth')->group(function(){
    Route::post('/logout',[AuthController::class,'logout']);
    Route::post('/change-password',[AuthController::class,'changePassword']);
    Route::get('/',[GameController::class,'home'])->name('home');
    Route::middleware(EnsureInitialPasswordChanged::class)->group(function(){
        Route::get('/dashboard',[DashboardController::class,'index']);
        Route::get('/wallet',[WalletController::class,'index']);
        Route::post('/wallet/request',[WalletController::class,'request'])->middleware('throttle:10,1');
        Route::get('/my-bets',[GameController::class,'history']);
        Route::get('/api/state',[GameController::class,'state'])->middleware('throttle:120,1');
        Route::post('/api/cards',[GameController::class,'buy'])->middleware('throttle:20,1');
        Route::post('/api/side-bet',[GameController::class,'sideBet'])->middleware('throttle:10,1');
        Route::post('/invites',[ControlController::class,'invite'])->middleware('throttle:15,1');
        Route::post('/admin/cash-request',[OperationsController::class,'processCash'])->middleware('throttle:30,1');
        Route::post('/admin/test-credit',[OperationsController::class,'directCredit'])->middleware('throttle:20,1');
        Route::post('/admin/settings',[OperationsController::class,'settings']);
        Route::post('/commission/rate',[OperationsController::class,'rate']);
        Route::post('/admin/mode',[OperationsController::class,'mode']);
        Route::post('/admin/draw',[OperationsController::class,'draw'])->middleware('throttle:30,1');
    });
});
