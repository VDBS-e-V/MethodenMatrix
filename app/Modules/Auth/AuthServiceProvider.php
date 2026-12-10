<?php

namespace App\Modules\Auth;

use App\Modules\Auth\Services\OidcClient;
use App\Modules\Auth\Services\OidcDiscoveryClient;
use Illuminate\Support\ServiceProvider;

final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(OidcDiscoveryClient::class, function (): OidcDiscoveryClient {
            $baseUrl = (string) config('services.vereinsportal.base_url');

            return new OidcDiscoveryClient($baseUrl);
        });

        $this->app->singleton(OidcClient::class, function ($app): OidcClient {
            return new OidcClient(
                $app->make(OidcDiscoveryClient::class),
                (string) config('services.vereinsportal.client_id'),
                (string) config('services.vereinsportal.client_secret'),
                (string) config('services.vereinsportal.redirect_uri'),
                (string) config('services.vereinsportal.scopes'),
            );
        });
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
