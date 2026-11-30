<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTenantWorkspace;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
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
        $middleware->web(append: [SetLocale::class, SecurityHeaders::class]);
        $middleware->alias(['role' => EnsureRole::class, 'active' => EnsureUserIsActive::class, 'tenant' => EnsureTenantWorkspace::class]);
        $middleware->authenticateSessions(); // sessions die when the password changes (other devices are signed out)
        $middleware->redirectUsersTo('/dashboard');
        $middleware->trustProxies(at: env('TRUSTED_PROXIES') ?: null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
