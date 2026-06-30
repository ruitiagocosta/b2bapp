<?php

use App\Modules\OrderModule\Controllers\OrderController;
use App\Modules\OrderModule\Controllers\OrderStatusController;
use Illuminate\Support\Facades\Route;

/*
 * Order API Routes
 *
 * All routes are prefixed with /api/v1
 */

Route::middleware('auth:sanctum')->group(function () {
    // Order routes (accessible by all authenticated users)
    Route::get('orders', [OrderController::class, 'index']);
    Route::get('orders/statistics', [OrderController::class, 'statistics']);
    Route::get('orders/workflow', [OrderController::class, 'workflow']);
    Route::get('orders/{id}', [OrderController::class, 'show']);
    Route::put('orders/{id}', [OrderController::class, 'update']);

    // Customer-only order actions
    Route::middleware('customer')->group(function () {
        Route::post('orders', [OrderController::class, 'store']);
        Route::post('orders/{id}/submit', [OrderController::class, 'submit']);
        Route::post('orders/{id}/cancel', [OrderController::class, 'cancel']);
    });

    // Admin-only order management
    Route::middleware('admin')->group(function () {
        Route::patch('orders/{id}/status', [OrderStatusController::class, 'update']);
    });
});