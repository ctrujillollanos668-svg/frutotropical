<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DepositController as AdminDepositController;
use App\Http\Controllers\Admin\PaymentMethodController as AdminPaymentMethodController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\WithdrawalController as AdminWithdrawalController;
use App\Http\Controllers\Client\DashboardController as ClientDashboardController;
use App\Http\Controllers\Client\DepositController as ClientDepositController;
use App\Http\Controllers\Client\PlanController as ClientPlanController;
use App\Http\Controllers\Client\RewardController as ClientRewardController;
use App\Http\Controllers\Client\SupportController as ClientSupportController;
use App\Http\Controllers\Client\TeamController as ClientTeamController;
use App\Http\Controllers\Client\WithdrawalController as ClientWithdrawalController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Landing pública
Route::get('/', [HomeController::class, 'index'])->name('home');

// Rutas seguras de imágenes QR y fallback de uploads/storage
Route::get('/payment-methods/{paymentMethod}/qr', [HomeController::class, 'paymentMethodQr'])->name('payment-methods.qr');
Route::get('/uploads/{folder}/{filename}', [HomeController::class, 'serveUpload'])
    ->where(['folder' => '[a-zA-Z0-9_-]+', 'filename' => '[a-zA-Z0-9._-]+'])
    ->name('uploads.fallback');
Route::get('/storage/{folder}/{filename}', [HomeController::class, 'serveUpload'])
    ->where(['folder' => '[a-zA-Z0-9_-]+', 'filename' => '[a-zA-Z0-9._-]+'])
    ->name('storage.fallback');

// Autenticación (Laravel Breeze)
require __DIR__.'/auth.php';

// Módulos del Cliente
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [ClientDashboardController::class, 'index'])->name('dashboard');
    Route::get('/live/sync', [ClientDashboardController::class, 'liveSync'])->name('live.sync');

    Route::get('/plans', [ClientPlanController::class, 'index'])->name('plans.index');
    Route::post('/plans/{plan}/buy', [ClientPlanController::class, 'buy'])->name('plans.buy');
    Route::get('/my-plans', [ClientPlanController::class, 'myPlans'])->name('my-plans');
    Route::post('/plans/{userPlan}/claim', [ClientPlanController::class, 'claim'])->name('plans.claim');

    Route::get('/deposit', [ClientDepositController::class, 'index'])->name('deposit.index');
    Route::post('/deposit', [ClientDepositController::class, 'store'])->name('deposit.store');

    Route::get('/withdraw', [ClientWithdrawalController::class, 'index'])->name('withdraw.index');
    Route::post('/withdraw', [ClientWithdrawalController::class, 'store'])->name('withdraw.store');

    Route::get('/my-team', [ClientTeamController::class, 'index'])->name('my-team');

    Route::get('/rewards/red-packet', [ClientRewardController::class, 'redPacket'])->name('rewards.red-packet');
    Route::post('/rewards/red-packet/claim', [ClientRewardController::class, 'claimRedPacket'])->name('rewards.red-packet.claim');

    Route::get('/support', [ClientSupportController::class, 'index'])->name('support.index');
    Route::post('/support/chat', [ClientSupportController::class, 'chat'])->name('support.chat');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Panel de Administrador
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'admin'])
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/notifications/check', [AdminDashboardController::class, 'checkNotifications'])->name('notifications.check');

        // Depósitos
        Route::get('/deposits', [AdminDepositController::class, 'index'])->name('deposits.index');
        Route::post('/deposits/{deposit}/approve', [AdminDepositController::class, 'approve'])->name('deposits.approve');
        Route::post('/deposits/{deposit}/reject', [AdminDepositController::class, 'reject'])->name('deposits.reject');
        Route::delete('/deposits/{deposit}', [AdminDepositController::class, 'destroy'])->name('deposits.destroy');

        // Retiros
        Route::get('/withdrawals', [AdminWithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::post('/withdrawals/{withdrawal}/approve', [AdminWithdrawalController::class, 'approve'])->name('withdrawals.approve');
        Route::post('/withdrawals/{withdrawal}/reject', [AdminWithdrawalController::class, 'reject'])->name('withdrawals.reject');

        // Planes VIP
        Route::get('/plans', [AdminPlanController::class, 'index'])->name('plans.index');
        Route::post('/plans', [AdminPlanController::class, 'store'])->name('plans.store');
        Route::put('/plans/{plan}', [AdminPlanController::class, 'update'])->name('plans.update');
        Route::post('/plans/{plan}/toggle-status', [AdminPlanController::class, 'toggleStatus'])->name('plans.toggle-status');
        Route::post('/plans/{plan}/toggle-home', [AdminPlanController::class, 'toggleHome'])->name('plans.toggle-home');
        Route::delete('/plans/{plan}', [AdminPlanController::class, 'destroy'])->name('plans.destroy');

        // Usuarios
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}/details', [AdminUserController::class, 'show'])->name('users.show');
        Route::post('/users/{user}/balance', [AdminUserController::class, 'adjustBalance'])->name('users.balance');
        Route::post('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::post('/users/{user}/password', [AdminUserController::class, 'updatePassword'])->name('users.password');

        // Métodos de Pago y QR
        Route::get('/payment-methods', [AdminPaymentMethodController::class, 'index'])->name('payment-methods.index');
        Route::post('/payment-methods', [AdminPaymentMethodController::class, 'store'])->name('payment-methods.store');
        Route::put('/payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'update'])->name('payment-methods.update');
        Route::post('/payment-methods/{paymentMethod}/toggle-status', [AdminPaymentMethodController::class, 'toggleStatus'])->name('payment-methods.toggle-status');
        Route::delete('/payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');

        // Soporte
        Route::get('/support', [AdminSupportController::class, 'edit'])->name('support.edit');
        Route::post('/support', [AdminSupportController::class, 'update'])->name('support.update');
    });
