<?php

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
        // `esh_tz` is written by plain JavaScript in the layout (the browser's
        // own timezone, used to show class times on the viewer's clock). It is
        // not one of Laravel's encrypted cookies, so the encrypter must leave
        // it alone — otherwise every cookie is decrypted, this one fails and is
        // discarded, and schedules stay on the school clock. The value is
        // validated against PHP's timezone list in App\Services\ViewerTimeZone
        // before it is used.
        $middleware->encryptCookies(except: [\App\Services\ViewerTimeZone::COOKIE]);

        // School-provisioned accounts (notes 12) must replace their temporary
        // password before reaching anything but the change-password screen.
        // This ran as the last entry of the "web" group on Laravel 8; appending
        // it keeps that order, so it also runs after the session is started.
        $middleware->web(append: [
            \App\Http\Middleware\EnsurePasswordIsChanged::class,
        ]);

        // The only route middleware this app defines itself (routes/web.php
        // uses role:admin,ceo / role:tutor / role:parent / role:learner).
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
