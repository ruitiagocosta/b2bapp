<?php

use App\Modules\CustomerModule\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;

/*
 * Customer API Routes
 *
 * All routes are prefixed with /api/v1
 */

Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('customers', [CustomerController::class, 'index']);
    Route::get('customers/check-email', [CustomerController::class, 'checkEmail']);
    Route::get('customers/{id}', [CustomerController::class, 'show']);
    Route::post('customers', [CustomerController::class, 'store']);
    Route::patch('customers/{id}/status', [CustomerController::class, 'updateStatus']);
});
