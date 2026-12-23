<?php

use App\Http\Middleware\EnsureCounsellorVerified;
use App\Http\Middleware\LogSensitiveDataAccess;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            LogSensitiveDataAccess::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'counsellor.verified' => EnsureCounsellorVerified::class,
            'audit.access' => LogSensitiveDataAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
