<?php

namespace App\Modules\Management;

use Illuminate\Support\ServiceProvider;

final class ManagementServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
