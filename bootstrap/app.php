<?php

use App\Http\Middleware\EnsureCompanyRole;
use App\Http\Middleware\EnsureCurrentCompany;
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
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));

        // Trust Heroku's load balancer (SSL termination proxy)
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'company.context' => EnsureCurrentCompany::class,
            'company.role' => EnsureCompanyRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
