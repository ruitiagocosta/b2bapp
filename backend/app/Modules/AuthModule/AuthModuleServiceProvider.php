<?php

namespace App\Modules\AuthModule;

use Illuminate\Support\ServiceProvider;
use App\Modules\AuthModule\Repositories\Contracts\UserRepositoryInterface;
use App\Modules\AuthModule\Repositories\UserRepository;

/**
 * Auth Module Service Provider
 *
 * Registers AuthModule services and configurations.
 */
class AuthModuleServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        // Register Repository binding
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);

        // Register Services
        $this->app->singleton(\App\Modules\AuthModule\Services\AuthService::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        // Load module routes
        $this->loadRoutesFrom(__DIR__ . '/Routes/api.php');

        // Load module migrations (optional, if module has specific migrations)
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        // Publish configuration (if needed)
        // $this->publishes([
        //     __DIR__ . '/config' => config_path('authmodule.php'),
        // ], 'authmodule-config');
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            UserRepositoryInterface::class,
            \App\Modules\AuthModule\Services\AuthService::class,
        ];
    }
}