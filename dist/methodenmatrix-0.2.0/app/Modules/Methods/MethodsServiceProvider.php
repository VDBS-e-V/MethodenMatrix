<?php

namespace App\Modules\Methods;

use Illuminate\Support\ServiceProvider;

final class MethodsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
