<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->appendToGroup('web', \App\Http\Middleware\SyncGoogleSheetsAfterMutation::class);
        $middleware->redirectTo(
            guests: '/login',
            users: '/karyawan'
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
