<?php

use App\Modules\CatalogModule\Controllers\PriceListController;
use App\Modules\CatalogModule\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

/*
 * Catalog API Routes
 *
 * All routes are prefixed with /api/v1
 */

Route::middleware('auth:sanctum')->group(function () {
    // Price list routes (admin-only)
    Route::middleware('admin')->get('price-lists', [PriceListController::class, 'index']);

    // Public product routes (all authenticated users can view)
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/categories', [ProductController::class, 'categories']);
    Route::get('products/{id}', [ProductController::class, 'show']);

    // Admin-only product management routes
    Route::middleware('admin')->group(function () {
        Route::post('products', [ProductController::class, 'store']);
        Route::patch('products/{id}', [ProductController::class, 'update']);
        Route::get('products/low-stock', [ProductController::class, 'lowStock']);
        Route::get('products/inventory-summary', [ProductController::class, 'inventorySummary']);
    });
});