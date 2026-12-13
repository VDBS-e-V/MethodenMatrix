<?php

use App\Modules\Auth\AuthServiceProvider;
use App\Modules\Management\ManagementServiceProvider;
use App\Modules\Methods\MethodsServiceProvider;
use App\Modules\ReferenceData\ReferenceDataServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AuthServiceProvider::class,
    ManagementServiceProvider::class,
    MethodsServiceProvider::class,
    ReferenceDataServiceProvider::class,
];
