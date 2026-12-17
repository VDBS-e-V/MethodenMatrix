<?php

use App\Modules\Auth\AuthServiceProvider;
use App\Modules\Export\ExportServiceProvider;
use App\Modules\Import\ImportServiceProvider;
use App\Modules\Management\ManagementServiceProvider;
use App\Modules\Methods\MethodsServiceProvider;
use App\Modules\ReferenceData\ReferenceDataServiceProvider;
use App\Modules\Search\SearchServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AuthServiceProvider::class,
    ExportServiceProvider::class,
    ImportServiceProvider::class,
    ManagementServiceProvider::class,
    MethodsServiceProvider::class,
    ReferenceDataServiceProvider::class,
    SearchServiceProvider::class,
];
