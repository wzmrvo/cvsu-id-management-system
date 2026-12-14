<?php

use App\Http\Middleware\EnsureConsent;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/sign-in');
        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            return match ($user?->role?->value) {
                'admin' => route('admin.dashboard'),
                'registrar' => route('registrar.overview'),
                default => route('student.dashboard'),
            };
        });
        $middleware->trustProxies(at: env('TRUSTED_PROXIES'));
        $middleware->web(append: [
            SecurityHeaders::class,
        ]);
        $middleware->alias([
            'role' => EnsureRole::class,
            'consent' => EnsureConsent::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
