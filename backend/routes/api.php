<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

/*
 * API v1 Routes
 * Main API entry point with version prefix
 */

Route::prefix('v1')->group(function () {
    // Auth routes
    Route::prefix('auth')->group(function () {
        // Public routes
        Route::post('login', 'App\Modules\AuthModule\Controllers\AuthController@login');

        // Protected routes (require authentication)
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', 'App\Modules\AuthModule\Controllers\AuthController@logout');
            Route::get('me', 'App\Modules\AuthModule\Controllers\AuthController@me');
        });
    });

    // Dashboard stats (all authenticated users)
    Route::middleware('auth:sanctum')->get('dashboard/stats', [DashboardController::class, 'stats']);

    // Load CustomerModule routes
    include_once base_path('app/Modules/CustomerModule/Routes/api.php');

    // Load CatalogModule routes
    include_once base_path('app/Modules/CatalogModule/Routes/api.php');

    // Load OrderModule routes
    include_once base_path('app/Modules/OrderModule/Routes/api.php');

    // Health check endpoint (optional)
    Route::get('/health', function () {
        return response()->json([
            'data' => [
                'status' => 'healthy',
                'timestamp' => now()->toIso8601String(),
                'version' => '1.0.0',
            ],
        ]);
    });
});

// Root API endpoint
Route::get('/', function () {
    return response()->json([
        'data' => [
            'message' => 'B2B E-commerce API',
            'version' => 'v1',
            'endpoints' => [
                'auth' => '/api/v1/auth',
                'products' => '/api/v1/products',
                'orders' => '/api/v1/orders',
                'health' => '/api/v1/health',
            ],
        ],
    ]);
});