<?php

namespace App\Modules\Auth;

use App\Modules\Auth\Services\OidcClient;
use App\Modules\Auth\Services\OidcDiscoveryClient;
use App\Modules\Auth\Support\NullUserProvider;
use Illuminate\Support\Facades\Auth;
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

        // Siehe config/auth.php: Illuminate\Auth\SessionGuard verlangt
        // zwingend einen echten UserProvider (kein null erlaubt), wird
        // hier aber nie zum tatsaechlichen Einloggen benutzt - nur damit
        // Illuminate\Session\DatabaseSessionHandler bei SESSION_DRIVER=
        // database nicht gegen eine leere Guard-Konfiguration laeuft.
        Auth::provider('null', fn (): NullUserProvider => new NullUserProvider());
    }
}
