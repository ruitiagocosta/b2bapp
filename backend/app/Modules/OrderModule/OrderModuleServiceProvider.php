<?php

namespace App\Modules\OrderModule;

use Illuminate\Support\ServiceProvider;
use App\Modules\OrderModule\Repositories\Contracts\OrderRepositoryInterface;
use App\Modules\OrderModule\Repositories\OrderRepository;

/**
 * Order Module Service Provider
 *
 * Registers OrderModule services and configurations.
 */
class OrderModuleServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        // Register Repository binding
        $this->app->bind(OrderRepositoryInterface::class, OrderRepository::class);

        // Register Services
        $this->app->singleton(\App\Modules\OrderModule\Services\OrderService::class);
        $this->app->singleton(\App\Modules\OrderModule\Services\OrderValidationService::class);
        $this->app->singleton(\App\Modules\OrderModule\Services\OrderStateService::class);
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
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            OrderRepositoryInterface::class,
            \App\Modules\OrderModule\Services\OrderService::class,
            \App\Modules\OrderModule\Services\OrderValidationService::class,
            \App\Modules\OrderModule\Services\OrderStateService::class,
        ];
    }
}
