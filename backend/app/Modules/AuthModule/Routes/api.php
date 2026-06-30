<?php

use App\Modules\AuthModule\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
 * Authentication API Routes
 *
 * All routes are prefixed with /api/v1
 */

Route::prefix('auth')->group(function () {
    // Public routes
    Route::post('login', [AuthController::class, 'login']);

    // Protected routes (require authentication)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});