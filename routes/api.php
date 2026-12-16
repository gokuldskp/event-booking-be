<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\VerifyWebhookSignature;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::prefix('payments')->group(function () {
        Route::post('/webhook', PaymentWebhookController::class)
            ->middleware(VerifyWebhookSignature::class);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('/users', UserController::class);
        Route::apiResource('/events', EventController::class);
        Route::post('/events/{event}/poster', [EventController::class, 'uploadPoster']);
        Route::apiResource('/events/{event}/reports', ReportController::class);
        Route::apiResource('/events/{event}/reservations', ReservationController::class);
        Route::get('/events/{event}/stats', [EventController::class, 'stats']);
        Route::get('events/{event}/waitlist', [EventController::class, 'waitlistIndex']);
        Route::post('events/{event}/waitlist', [EventController::class, 'waitlist']);
    });
});
