<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role'       => \App\Http\Middleware\CheckRole::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'redirect.role' => \App\Http\Middleware\RedirectByRole::class,
            'locale'     => \App\Http\Middleware\SetLocale::class,
        ]);
        $middleware->web(append: [\App\Http\Middleware\DemoGuard::class]);
        $middleware->trustProxies(at: '*'); // di belakang Cloudflare Tunnel
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
