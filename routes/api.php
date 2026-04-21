<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\JobController;
use App\Http\Controllers\Api\V1\MapController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\ShareController;
use App\Http\Controllers\Api\V1\WorkerController;
use Illuminate\Support\Facades\Route;

Route::post('v1/payments/webhook', [PaymentController::class, 'webhook']);

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::get('google', [AuthController::class, 'redirectToGoogle']);
        Route::get('google/callback', [AuthController::class, 'handleGoogleCallback']);
        Route::get('facebook', [AuthController::class, 'redirectToFacebook']);
        Route::get('facebook/callback', [AuthController::class, 'handleFacebookCallback']);

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
        });
    });

    Route::get('maps/workers/nearby', [MapController::class, 'nearbyWorkers']);
    Route::get('maps/geocode', [MapController::class, 'geocode']);
    Route::get('share/worker/{worker}', [ShareController::class, 'worker']);
    Route::get('share/job/{job}', [ShareController::class, 'job']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('workers', [WorkerController::class, 'index']);
        Route::get('workers/{worker}', [WorkerController::class, 'show']);
        Route::post('workers/profile', [WorkerController::class, 'storeOrUpdate']);
        Route::patch('workers/availability', [WorkerController::class, 'toggleAvailability']);

        Route::apiResource('jobs', JobController::class);
        Route::apiResource('bookings', BookingController::class)->only(['index', 'store', 'show']);
        Route::patch('bookings/{booking}/accept', [BookingController::class, 'accept']);
        Route::patch('bookings/{booking}/complete', [BookingController::class, 'complete']);
        Route::patch('bookings/{booking}/cancel', [BookingController::class, 'cancel']);
        Route::post('payments/intent', [PaymentController::class, 'createIntent']);
        Route::get('payments/history', [PaymentController::class, 'history']);
        Route::apiResource('reviews', ReviewController::class)->only(['store', 'destroy']);
        Route::get('workers/{worker}/reviews', [ReviewController::class, 'workerReviews']);
        Route::get('messages/conversations', [MessageController::class, 'conversations']);
        Route::get('messages/{user}', [MessageController::class, 'show']);
        Route::post('messages', [MessageController::class, 'store']);
        Route::patch('messages/{message}/read', [MessageController::class, 'markRead']);
    });
});
