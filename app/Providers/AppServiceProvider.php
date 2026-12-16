<?php

namespace App\Providers;

use App\Events\ApplicationStatusChanged;
use App\Events\StaffAccountReviewed;
use App\Listeners\SendApplicationStatusNotification;
use App\Listeners\SendStaffAccountReviewedNotification;
use App\Listeners\TrackNotificationDelivery;
use App\Models\MessageThread;
use App\Policies\DatabaseNotificationPolicy;
use App\Policies\MessageThreadPolicy;
use App\Services\Messaging\Inbound\InboundMailHandler;
use App\Services\Messaging\Inbound\NullInboundHandler;
use App\Services\Notifications\MailConfigGuard;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(InboundMailHandler::class, NullInboundHandler::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(MailConfigGuard $mailGuard): void
    {
        $isBuildCommand = $this->app->runningInConsole()
            && isset($_SERVER['argv'][1])
            && in_array($_SERVER['argv'][1], ['package:discover', 'vendor:publish', 'config:clear', 'route:clear', 'view:clear'], true);

        if ($this->app->isProduction()) {
            if (! $isBuildCommand && (config('app.debug') === true || empty(config('app.key')))) {
                throw new RuntimeException('Refusing to boot in production with APP_DEBUG=true or missing APP_KEY.');
            }
            if (! $isBuildCommand && config('data_management.allow_data_reset') === true) {
                throw new RuntimeException('Refusing to boot in production with ALLOW_DATA_RESET=true.');
            }
            $appUrl = rtrim((string) config('app.url'), '/');
            if ($appUrl !== '' && filter_var($appUrl, FILTER_VALIDATE_URL) !== false) {
                URL::forceRootUrl($appUrl);
            }
            URL::forceScheme('https');
        }

        if (! $isBuildCommand) {
            $mailGuard->enforceRuntimeGuard();
        }

        RateLimiter::for('data-preview', fn (Request $request) => Limit::perMinute(30)->by((string) ($request->user()?->id ?: $request->ip())));
        RateLimiter::for('data-export', fn (Request $request) => Limit::perMinute(10)->by((string) ($request->user()?->id ?: $request->ip())));
        RateLimiter::for('data-confirm', fn (Request $request) => Limit::perMinute(5)->by((string) ($request->user()?->id ?: $request->ip())));
        RateLimiter::for('data-execute', fn (Request $request) => Limit::perMinute(3)->by((string) ($request->user()?->id ?: $request->ip())));

        Gate::policy(DatabaseNotification::class, DatabaseNotificationPolicy::class);
        Gate::policy(MessageThread::class, MessageThreadPolicy::class);

        Event::listen(ApplicationStatusChanged::class, SendApplicationStatusNotification::class);
        Event::listen(StaffAccountReviewed::class, SendStaffAccountReviewedNotification::class);
        Event::listen(NotificationSent::class, [TrackNotificationDelivery::class, 'handleSent']);
        Event::listen(NotificationFailed::class, [TrackNotificationDelivery::class, 'handleFailed']);

        VerifyEmail::toMailUsing(function (object $notifiable, string $url) use ($mailGuard): MailMessage {
            $firstName = explode(' ', trim((string) ($notifiable->name ?? 'Student')))[0] ?: 'Student';

            return (new MailMessage)
                ->from((string) config('mail.from.address', 'noreply@cvsu.edu.ph'), $mailGuard->senderName())
                ->subject('CvSU ID Portal: Verify your CvSU email address')
                ->view(['emails.application-status', 'emails.application-status-text'], [
                    'firstName' => $firstName,
                    'title' => 'Verify your CvSU email address',
                    'summary' => 'Please verify your Cavite State University email address to activate portal access.',
                    'nextStep' => 'Click the button below to confirm your email address.',
                    'ctaLabel' => 'Verify email address',
                    'actionUrl' => $url,
                    'referenceNo' => null,
                    'slotDate' => null,
                    'slotTime' => null,
                    'slotLabel' => null,
                    'location' => null,
                    'remarks' => null,
                    'deadline' => null,
                    'replyTo' => $mailGuard->replyToAddress(),
                    'officeName' => __('notifications.office_name'),
                    'officeContact' => __('notifications.office_contact'),
                    'logoPath' => public_path('images/cvsu-logo.png'),
                ]);
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token) use ($mailGuard): MailMessage {
            $firstName = explode(' ', trim((string) ($notifiable->name ?? 'Student')))[0] ?: 'Student';
            $url = $mailGuard->appUrl('/reset-password/'.$token.'?email='.urlencode((string) $notifiable->getEmailForPasswordReset()));

            return (new MailMessage)
                ->from((string) config('mail.from.address', 'noreply@cvsu.edu.ph'), $mailGuard->senderName())
                ->subject('CvSU ID Portal: Reset your password')
                ->view(['emails.application-status', 'emails.application-status-text'], [
                    'firstName' => $firstName,
                    'title' => 'Reset your password',
                    'summary' => 'A password reset was requested for your Cavite State University ID Portal account.',
                    'nextStep' => 'If you made this request, click the button below to choose a new password. If not, you may ignore this message.',
                    'ctaLabel' => 'Reset password',
                    'actionUrl' => $url,
                    'referenceNo' => null,
                    'slotDate' => null,
                    'slotTime' => null,
                    'slotLabel' => null,
                    'location' => null,
                    'remarks' => null,
                    'deadline' => null,
                    'replyTo' => $mailGuard->replyToAddress(),
                    'officeName' => __('notifications.office_name'),
                    'officeContact' => __('notifications.office_contact'),
                    'logoPath' => public_path('images/cvsu-logo.png'),
                ]);
        });

        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            $destructiveCommands = [
                'migrate:fresh',
                'migrate:reset',
                'db:wipe',
            ];

            if (in_array($event->command, $destructiveCommands, true) && ! $this->app->environment(['local', 'testing'])) {
                throw new RuntimeException(sprintf(
                    'Command [%s] is blocked outside local and testing environments.',
                    $event->command,
                ));
            }
        });
    }
}
