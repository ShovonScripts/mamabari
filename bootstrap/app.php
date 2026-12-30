<?php

declare(strict_types=1);

use App\Http\Middleware\CheckStoreMaintenanceMode;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HandleSeoRedirects;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(HandleSeoRedirects::class);
        $middleware->web(append: [
            SecurityHeaders::class,
            CheckStoreMaintenanceMode::class,
            HandleInertiaRequests::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'webhooks/stripe',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
