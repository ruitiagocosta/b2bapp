<?php

use App\Providers\AppServiceProvider;
use App\Modules\AuthModule\AuthModuleServiceProvider;
use App\Modules\CatalogModule\CatalogModuleServiceProvider;
use App\Modules\OrderModule\OrderModuleServiceProvider;

return [
    AppServiceProvider::class,
    AuthModuleServiceProvider::class,
    CatalogModuleServiceProvider::class,
    OrderModuleServiceProvider::class,
];
