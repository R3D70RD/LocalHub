<?php

use App\Http\Middleware\LogSlowRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // En-têtes de sécurité appliqués à toutes les réponses (Web + API).
        // Les proxies de confiance se configurent dans config/trustedproxy.php
        // (lu par le middleware TrustProxies au moment de la requête).
        $middleware->append(SecurityHeaders::class);

        // Applique le limiteur nommé « api » à toutes les routes /api/v1.
        $middleware->throttleApi('api');

        $middleware->web(append: [
            SetLocale::class,
            LogSlowRequests::class,
        ]);

        $middleware->api(append: [
            LogSlowRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
