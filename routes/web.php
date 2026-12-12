<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\AccountAdminController;
use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AgentLoadController;
use App\Http\Controllers\AgentDownlineLoadController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\BingoChatController;
use App\Http\Controllers\LoadTargetController;
use App\Http\Controllers\RoundCancellationController;
use App\Http\Controllers\CashReceiptController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RoundDetailController;
use App\Http\Middleware\EnsureInitialPasswordChanged;
use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Support\Facades\Route;

Route::middleware(\App\Http\Middleware\PrivateCloudTest::class)->group(function () {
require __DIR__.'/bingo_v15.php';

Route::redirect('/login', '/auth')->name('login');
Route::middleware('guest')->group(function () {
    Route::get('/auth', [AuthController::class, 'form']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:bingo-login');
    Route::get('/register', [AuthController::class, 'form'])->name('signup');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});
Route::middleware(['auth', EnsureActiveAccount::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::get('/', [GameController::class, 'home'])->name('home');
    Route::middleware(EnsureInitialPasswordChanged::class)->group(function () {
        Route::get('/dashboard', [PortalController::class, 'show'])->name('dashboard');
        Route::get('/dashboard/{section}', [PortalController::class, 'show'])->name('portal.section');
        Route::get('/dashboard/rounds/{round}', [RoundDetailController::class, 'show'])->whereNumber('round')->name('round.details');
        Route::get('/stage', [GameController::class, 'preview'])->name('game.stage');
        Route::get('/wallet', [WalletController::class, 'index']);
        Route::get('/agent/commission-wallet', [\App\Http\Controllers\Agent\CommissionWalletController::class, 'index'])->name('agent.commission.wallet');
        Route::post('/agent/commission-wallet/convert', [\App\Http\Controllers\Agent\CommissionWalletController::class, 'convert'])->middleware('throttle:8,1')->name('agent.commission.convert');
        Route::get('/payment-gateway', function(){return view('payment-gateway');})->name('payment.gateway');
        Route::post('/wallet/request', [WalletController::class, 'request'])->middleware('throttle:10,1');
        Route::get('/my-bets', [GameController::class, 'history']);
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
        Route::get('/api/load-activity', [\App\Http\Controllers\LoadActivityNoticeController::class, 'index'])->middleware('throttle:30,1');
        Route::get('/api/state', [GameController::class, 'state'])->middleware('throttle:bingo-state');
        Route::get('/api/chat', [BingoChatController::class, 'index'])->middleware('throttle:60,1');
        Route::post('/api/chat', [BingoChatController::class, 'store'])->middleware('throttle:bingo-chat-send');
        Route::delete('/admin/chat/{id}', [BingoChatController::class, 'remove'])->whereNumber('id');
        Route::post('/admin/chat/settings', [BingoChatController::class, 'settings']);
        Route::get('/api/load-targets', [LoadTargetController::class, 'index'])->middleware('throttle:90,1');
        Route::post('/api/cards', [GameController::class, 'buy'])->middleware('throttle:20,1');
        Route::post('/dashboard/invitations/{id}/revoke', [InvitationController::class, 'revoke'])->whereNumber('id');
        Route::post('/dashboard/accounts/create', [AdminAccountController::class, 'store'])->middleware('throttle:8,1')->name('admin.accounts.create');
        Route::post('/dashboard/users/{user}/status', [AccountAdminController::class, 'status'])->whereNumber('user');
        Route::post('/admin/cash-request', [OperationsController::class, 'processCash'])->middleware('throttle:30,1');
        Route::get('/admin/cash-receipts/{id}', [CashReceiptController::class, 'show'])->whereNumber('id')->middleware('throttle:20,1');
        Route::post('/admin/company-credit', [OperationsController::class, 'directCredit'])->middleware('throttle:12,1');
        Route::post('/admin/settings', [OperationsController::class, 'settings']);
        Route::post('/commission/rate', [OperationsController::class, 'rate']);
        Route::post('/agent/player-load', [AgentLoadController::class, 'store'])->middleware('throttle:10,1');
        Route::post('/agent/downline-load', [AgentDownlineLoadController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/reports/export/{type}', [ReportExportController::class, 'download'])->middleware('throttle:10,1')->name('reports.export');
        Route::post('/admin/mode', [OperationsController::class, 'mode']);
        Route::post('/admin/draw', [OperationsController::class, 'draw'])->middleware('throttle:30,1');
        Route::post('/admin/rounds/{round}/cancel', [RoundCancellationController::class, 'cancel'])->whereNumber('round')->middleware('throttle:6,1');
    });
});

// ACCOUNT_PROFILE_V1523: account settings routes only
require __DIR__.'/account_profile.php';

// BINGO_V1524_ADMIN_PLAYER_PASSWORD
require __DIR__.'/admin_player_password_v1524.php';
});
