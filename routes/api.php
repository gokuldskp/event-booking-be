<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\ReservationIdempotencyCheck;
use App\Http\Middleware\VerifyWebhookSignature;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::prefix('payments')->group(function () {
        Route::post('/webhook', PaymentWebhookController::class)
            ->middleware(VerifyWebhookSignature::class);
    });

    Route::get('/events/upcoming', [EventController::class, 'upcoming'])->middleware('throttle:60,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('/users', UserController::class);
        Route::apiResource('/events', EventController::class);
        Route::post('/events/{event}/poster', [EventController::class, 'uploadPoster']);
        Route::post('/events/{event}/publish', [EventController::class, 'publish']);
        Route::get('/reports', [ReportController::class, 'all']);
        Route::get('/events/{event}/reports/{report}', [ReportController::class, 'show'])->scopeBindings();
        Route::post('/events/{event}/reports', [ReportController::class, 'store'])->middleware('throttle:10,1');
        Route::apiResource('/events/{event}/reservations', ReservationController::class)->except('store')->scoped();
        Route::post('/events/{event}/reservations', [ReservationController::class, 'store'])->middleware(ReservationIdempotencyCheck::class);
        Route::get('/events/{event}/stats', [EventController::class, 'stats']);
        Route::post('events/{event}/waitlist', [EventController::class, 'waitlist']);
    });
});
