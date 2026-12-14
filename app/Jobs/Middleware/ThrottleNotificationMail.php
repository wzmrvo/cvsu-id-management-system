<?php

namespace App\Jobs\Middleware;

use App\Services\Notifications\MailConfigGuard;
use App\Services\Notifications\NotificationDispatcher;
use Closure;
use Illuminate\Support\Facades\RateLimiter;

class ThrottleNotificationMail
{
    public function handle(object $job, Closure $next): void
    {
        if (property_exists($job, 'channel') && $job->channel !== 'mail') {
            $next($job);

            return;
        }

        $guard = app(MailConfigGuard::class);
        $dispatcher = app(NotificationDispatcher::class);

        if ($dispatcher->currentDailySendCount() >= $guard->maxPerDay()) {
            $job->release(3600);

            return;
        }

        $maxPerMinute = $guard->maxPerMinute();
        if (RateLimiter::tooManyAttempts('notifications-mail-per-minute', $maxPerMinute)) {
            $delay = max(5, RateLimiter::availableIn('notifications-mail-per-minute'));
            $job->release($delay);

            return;
        }

        RateLimiter::hit('notifications-mail-per-minute', 60);

        $next($job);
    }
}
