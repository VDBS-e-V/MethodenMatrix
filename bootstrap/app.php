<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Inertia\Inertia;
use Throwable;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Allgemeine Fehlerseiten laufen ueber eine gemeinsame Inertia-Seite
        // (resources/js/Pages/Errors/Error.jsx), siehe M01.3/F-01. Keine
        // Stacktraces, Pfade, Schluessel oder Verbindungsdaten in der
        // Produktionsumgebung (M01-A07).
        $exceptions->respond(function ($response, Throwable $exception, $request) {
            $status = method_exists($exception, 'getStatusCode')
                ? $exception->getStatusCode()
                : $response->getStatusCode();

            if (! app()->hasDebugModeEnabled()
                && $request->expectsJson() === false
                && in_array($status, [403, 404, 419, 429, 500, 503], true)
            ) {
                return Inertia::render('Errors/Error', ['status' => $status])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return $response;
        });
    })->create();
