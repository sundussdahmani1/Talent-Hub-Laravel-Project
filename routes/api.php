<?php

use App\Http\Controllers\Api\ApplicantController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OfferController;
use Illuminate\Support\Facades\Route;

// API REST versionnée : /api/v1.
// Authentification : POST /auth/token (JWT de 15 minutes + jeton de renouvellement), POST /auth/refresh,
// ou jeton personnel généré depuis le profil. En-tête : Authorization: Bearer ...
Route::prefix('v1')->group(function () {
    Route::post('/auth/token', [AuthController::class, 'token'])->middleware('throttle:api-login');
    Route::post('/auth/refresh', [AuthController::class, 'refresh'])->middleware('throttle:api-login');
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::middleware(['api.token', 'throttle:api'])->group(function () {
        Route::get('/me', fn () => ['data' => request()->user()->only(['id', 'name', 'email', 'role'])]);

        Route::get('/offers', [OfferController::class, 'index']);
        Route::post('/offers', [OfferController::class, 'store']);
        Route::get('/offers/{id}', [OfferController::class, 'show']);
        Route::post('/offers/{id}/applications', [ApplicantController::class, 'store']);

        Route::get('/applications', [ApplicationController::class, 'index']);
        Route::get('/applications/{id}', [ApplicationController::class, 'show']);
        Route::post('/applications/{id}/move', [ApplicationController::class, 'move']);
    });
});
