<?php

namespace App\Services\Errors;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ErrorHandlerService
{
    /**
     * Resolve or generate the correlation ID for the current request.
     */
    public function resolveRequestId(Request $request): string
    {
        $existing = $request->attributes->get('request_id');
        if (is_string($existing) && $existing !== '') {
            return $existing;
        }

        $incoming = (string) $request->headers->get('X-Request-Id', '');
        $requestId = preg_match('/^[A-Za-z0-9\-_]{8,64}$/', $incoming) === 1
            ? $incoming
            : (string) Str::ulid();

        $request->attributes->set('request_id', $requestId);

        return $requestId;
    }

    /**
     * Finalize rendered exception responses with correlation headers, security headers, and safe logging.
     */
    public function finalizeResponse(Response $response, Throwable $e, Request $request): Response
    {
        $requestId = $this->resolveRequestId($request);
        $response->headers->set('X-Request-Id', $requestId);

        $status = $response->getStatusCode();
        if ($status >= 400) {
            $this->ensureBaselineSecurityHeaders($response);
            $this->logHttpError($response, $e, $request, $requestId, $status);
        }

        return $response;
    }

    /**
     * Build safe view context data for custom error templates without throwing secondary errors.
     *
     * @return array{
     *     requestId: string,
     *     isAuthenticated: bool,
     *     homeUrl: string,
     *     loginUrl: string,
     *     previousUrl: string|null,
     *     isUnsafeMethod: bool,
     *     safeRetryUrl: string,
     *     retryAfter: int|null,
     *     supportEmail: string|null,
     *     supportMailto: string|null,
     *     testingPhase: bool,
     *     testingLabel: string,
     *     testingMessage: string,
     *     timestamp: string
     * }
     */
    public function viewContext(Request $request, ?Throwable $exception, int $status): array
    {
        $requestId = $this->resolveRequestId($request);
        $isAuthenticated = false;
        $homeUrl = '/';

        try {
            $isAuthenticated = auth()->hasUser();
            if ($isAuthenticated && $status < 500) {
                $user = auth()->user();
                $roleValue = $user?->role?->value ?? null;
                $homeUrl = match ($roleValue) {
                    'admin' => Route::has('admin.dashboard') ? route('admin.dashboard', [], false) : '/admin',
                    'registrar' => Route::has('registrar.overview') ? route('registrar.overview', [], false) : '/registrar',
                    'student' => Route::has('student.dashboard') ? route('student.dashboard', [], false) : '/student/dashboard',
                    default => '/',
                };
            }
        } catch (Throwable) {
            $isAuthenticated = false;
            $homeUrl = '/';
        }

        $loginUrl = '/sign-in';
        try {
            if (Route::has('login')) {
                $loginUrl = route('login', [], false);
            }
        } catch (Throwable) {
            $loginUrl = '/sign-in';
        }

        $previousUrl = $this->resolveSameOriginPreviousUrl($request);
        $isUnsafeMethod = ! $request->isMethodSafe();
        $safeRetryUrl = $request->isMethodSafe()
            ? $request->getRequestUri()
            : ($previousUrl ?? $homeUrl);

        $retryAfter = $this->extractRetryAfterSeconds($exception);

        $rawSupport = trim((string) config('app.support_email', ''));
        $supportEmail = filter_var($rawSupport, FILTER_VALIDATE_EMAIL) !== false ? $rawSupport : null;
        $supportMailto = $supportEmail !== null
            ? 'mailto:'.$supportEmail.'?'.http_build_query([
                'subject' => "CvSU ID Portal Error {$status} (Ref: {$requestId})",
            ])
            : null;

        $timezone = (string) config('app.timezone', 'Asia/Manila');
        try {
            $timestamp = now()->timezone($timezone)->format('M j, Y · g:i A T');
        } catch (Throwable) {
            $timestamp = date('M j, Y · g:i A');
        }

        return [
            'requestId' => $requestId,
            'isAuthenticated' => $isAuthenticated,
            'homeUrl' => $homeUrl,
            'loginUrl' => $loginUrl,
            'previousUrl' => $previousUrl,
            'isUnsafeMethod' => $isUnsafeMethod,
            'safeRetryUrl' => $safeRetryUrl,
            'retryAfter' => $retryAfter,
            'supportEmail' => $supportEmail,
            'supportMailto' => $supportMailto,
            'testingPhase' => (bool) config('app.testing_phase', true),
            'testingLabel' => (string) config('app.testing_phase_label', 'TESTING ENVIRONMENT'),
            'testingMessage' => (string) config('app.testing_phase_message', 'This system is currently undergoing testing and evaluation. Some features may be temporarily unavailable.'),
            'timestamp' => $timestamp,
        ];
    }

    /**
     * Guarantee baseline defensive headers on error responses rendered before route middleware.
     */
    private function ensureBaselineSecurityHeaders(Response $response): void
    {
        if (! $response->headers->has('X-Frame-Options')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        }

        if (! $response->headers->has('X-Content-Type-Options')) {
            $response->headers->set('X-Content-Type-Options', 'nosniff');
        }

        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }

    /**
     * Emit structured non-PII diagnostic logs for HTTP error responses.
     */
    private function logHttpError(
        Response $response,
        Throwable $e,
        Request $request,
        string $requestId,
        int $status,
    ): void {
        try {
            $level = match (true) {
                $status >= 500 => 'error',
                in_array($status, [404, 422], true) => 'info',
                default => 'warning',
            };

            $authenticated = false;
            try {
                $authenticated = auth()->hasUser();
            } catch (Throwable) {
                $authenticated = false;
            }

            $context = [
                'status' => $status,
                'method' => $request->getMethod(),
                'path' => '/'.ltrim($request->path(), '/'),
                'route_name' => $request->route()?->getName(),
                'allowed_methods' => $response->headers->get('Allow'),
                'retry_after' => $response->headers->get('Retry-After'),
                'exception' => $e::class,
                'request_id' => $requestId,
                'timestamp' => now()->toIso8601String(),
                'environment' => (string) config('app.env', 'production'),
                'testing_phase' => (bool) config('app.testing_phase', true),
                'host' => $request->getHost(),
                'authenticated' => $authenticated,
            ];

            Log::log($level, 'HTTP error response', $context);
        } catch (Throwable) {
            // Never allow logging failures to break error page rendering.
        }
    }

    /**
     * Parse a safe same-origin relative Referer URI for navigation back.
     */
    private function resolveSameOriginPreviousUrl(Request $request): ?string
    {
        $referer = $request->headers->get('referer');
        if (! is_string($referer)) {
            return null;
        }

        $referer = trim($referer);
        if ($referer === '' || str_contains($referer, '\\')) {
            return null;
        }

        $parsed = parse_url($referer);
        if (! is_array($parsed)) {
            return null;
        }

        if (isset($parsed['scheme']) || isset($parsed['host'])) {
            $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
            if (! in_array($scheme, ['http', 'https'], true)) {
                return null;
            }

            $host = strtolower((string) ($parsed['host'] ?? ''));
            if ($host === '' || $host !== strtolower($request->getHost())) {
                return null;
            }
        } elseif (! str_starts_with($referer, '/') || str_starts_with($referer, '//')) {
            return null;
        }

        $path = '/'.ltrim((string) ($parsed['path'] ?? '/'), '/');
        $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?'.$parsed['query'] : '';
        $relative = $path.$query;

        if ($relative === $request->getRequestUri()) {
            return null;
        }

        return $relative;
    }

    /**
     * Extract positive integer Retry-After seconds from an HTTP exception when provided.
     */
    private function extractRetryAfterSeconds(?Throwable $exception): ?int
    {
        if (! $exception instanceof HttpExceptionInterface) {
            return null;
        }

        $headers = $exception->getHeaders();
        $raw = $headers['Retry-After'] ?? $headers['retry-after'] ?? null;

        if ($raw === null || ! is_numeric($raw)) {
            return null;
        }

        $seconds = (int) $raw;
        if ($seconds <= 0) {
            return null;
        }

        return min($seconds, 3600);
    }
}
