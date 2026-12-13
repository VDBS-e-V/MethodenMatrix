<?php

namespace App\Modules\ReferenceData;

use Illuminate\Support\ServiceProvider;

final class ReferenceDataServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
