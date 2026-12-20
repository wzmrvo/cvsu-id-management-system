<?php

use App\Http\Middleware\AttachRequestId;
use App\Http\Middleware\EnsureConsent;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use App\Services\Errors\ErrorHandlerService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AttachRequestId::class);
        $middleware->redirectGuestsTo('/sign-in');
        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            return match ($user?->role?->value) {
                'admin' => route('admin.dashboard'),
                'registrar' => route('registrar.overview'),
                default => route('student.dashboard'),
            };
        });
        $trustedProxies = env('TRUSTED_PROXIES');
        if ($trustedProxies === null || $trustedProxies === '') {
            $trustedProxies = env('APP_ENV') === 'production' ? '*' : null;
        }
        $middleware->trustProxies(at: $trustedProxies);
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

        $exceptions->respond(function (Response $response, Throwable $e, Request $request): Response {
            return app(ErrorHandlerService::class)->finalizeResponse($response, $e, $request);
        });
    })->create();
