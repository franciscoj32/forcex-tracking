<?php

use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\TrackLastActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'module' => EnsureModuleEnabled::class,
        ]);

        // Ultima actividad del usuario ("en linea" y salida estimada del historial).
        $middleware->web(append: [TrackLastActivity::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
