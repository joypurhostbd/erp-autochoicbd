<?php

use App\Providers\AppServiceProvider;
use App\Providers\TenancyServiceProvider;
use App\Ship\Providers\ModuleServiceProvider;
use App\Ship\Providers\StorageServiceProvider;

return [
    AppServiceProvider::class,
    TenancyServiceProvider::class,
    ModuleServiceProvider::class,
    StorageServiceProvider::class,
];
