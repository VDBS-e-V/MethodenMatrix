<?php

use App\Modules\Auth\AuthServiceProvider;
use App\Modules\Methods\MethodsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AuthServiceProvider::class,
    MethodsServiceProvider::class,
];
