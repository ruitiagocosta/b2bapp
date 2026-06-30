<?php

namespace App\Modules\CatalogModule;

use Illuminate\Support\ServiceProvider;
use App\Modules\CatalogModule\Repositories\Contracts\ProductRepositoryInterface;
use App\Modules\CatalogModule\Repositories\ProductRepository;

/**
 * Catalog Module Service Provider
 *
 * Registers CatalogModule services and configurations.
 */
class CatalogModuleServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        // Register Repository binding
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);

        // Register Services
        $this->app->singleton(\App\Modules\CatalogModule\Services\ProductService::class);
        $this->app->singleton(\App\Modules\CatalogModule\Services\PricingService::class);
        $this->app->singleton(\App\Modules\CatalogModule\Services\InventoryService::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        // Routes are loaded via routes/api.php with the v1 prefix

        // Load module migrations (if any)
        // $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        // Publish configuration (if needed)
        // $this->publishes([
        //     __DIR__ . '/config' => config_path('catalogmodule.php'),
        // ], 'catalogmodule-config');
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            ProductRepositoryInterface::class,
            \App\Modules\CatalogModule\Services\ProductService::class,
            \App\Modules\CatalogModule\Services\PricingService::class,
            \App\Modules\CatalogModule\Services\InventoryService::class,
        ];
    }
}