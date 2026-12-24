<?php

use App\Http\Controllers\Api\MobileApiController;
use App\Http\Controllers\Api\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

// Rutas públicas de la API móvil
Route::post('/login', [MobileApiController::class, 'login']);
Route::post('/register', [MobileApiController::class, 'register']);
Route::get('/plans', [MobileApiController::class, 'plans']);

// Webhook seguro de Telegram
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])->name('api.telegram.webhook');

// Rutas protegidas con Bearer Token (api.auth)
Route::middleware('api.auth')->group(function () {
    Route::post('/logout', [MobileApiController::class, 'logout']);
    Route::get('/profile', [MobileApiController::class, 'profile']);

    Route::get('/my-plans', [MobileApiController::class, 'myPlans']);
    Route::post('/plans/{plan}/buy', [MobileApiController::class, 'buyPlan']);
    Route::post('/plans/{userPlan}/claim', [MobileApiController::class, 'claimPlan']);

    Route::get('/deposits', [MobileApiController::class, 'depositInfo']);
    Route::post('/deposits', [MobileApiController::class, 'submitDeposit']);

    Route::get('/withdrawals', [MobileApiController::class, 'withdrawalInfo']);
    Route::post('/withdrawals', [MobileApiController::class, 'submitWithdrawal']);

    Route::get('/team', [MobileApiController::class, 'team']);
});
