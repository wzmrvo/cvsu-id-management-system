<?php

namespace App\Services\Notifications;

use App\Models\Setting;
use Illuminate\Support\Facades\Mail;

class MailConfigGuard
{
    /**
     * Essential notification keys that cannot be disabled by admin settings.
     *
     * @var list<string>
     */
    public const array ESSENTIAL_EVENTS = [
        'application_submitted',
        'application_needs_correction',
        'application_resubmitted',
        'application_approved',
        'application_rejected',
        'claiming_slot_confirmed',
        'claiming_slot_missed',
        'claiming_slot_rescheduled',
        'claiming_slot_cancelled',
        'id_claimed',
        'staff_account_approved',
        'staff_account_rejected',
    ];

    /**
     * Optional notification keys that can be toggled in admin settings.
     *
     * @var list<string>
     */
    public const array OPTIONAL_EVENTS = [
        'claiming_reminder',
        'id_ready',
    ];

    /**
     * Enforce safe mail transport outside production.
     */
    public function enforceRuntimeGuard(): void
    {
        if (app()->isProduction() || app()->runningUnitTests()) {
            return;
        }

        $allowReal = (bool) config('mail.allow_real', false);
        $redirect = $this->devRedirectAddress();

        if (! $allowReal || $redirect === null) {
            config(['mail.default' => 'log']);

            return;
        }

        Mail::alwaysTo($redirect);
    }

    public function shouldSendRealMail(): bool
    {
        if (app()->isProduction() || app()->runningUnitTests()) {
            return true;
        }

        return (bool) config('mail.allow_real', false) && $this->devRedirectAddress() !== null;
    }

    public function devRedirectAddress(): ?string
    {
        $fromSetting = trim((string) (Setting::getValue('mail_dev_redirect', ['email' => ''])['email'] ?? ''));
        $candidate = $fromSetting !== '' ? $fromSetting : trim((string) config('mail.dev_redirect', ''));

        return filter_var($candidate, FILTER_VALIDATE_EMAIL) ? $candidate : null;
    }

    public function isEventEnabled(string $eventKey): bool
    {
        if (in_array($eventKey, self::ESSENTIAL_EVENTS, true)) {
            return true;
        }

        $toggles = Setting::getValue('mail_optional_toggles', [
            'claiming_reminder' => true,
            'id_ready' => true,
        ]);

        return (bool) ($toggles[$eventKey] ?? true);
    }

    public function senderName(): string
    {
        $configured = trim((string) (Setting::getValue('mail_settings', [])['sender_name'] ?? ''));

        return $configured !== '' ? $configured : (string) config('mail.from.name', 'CvSU ID Portal');
    }

    public function replyToAddress(): ?string
    {
        $configured = trim((string) (Setting::getValue('mail_settings', [])['reply_to'] ?? ''));

        return filter_var($configured, FILTER_VALIDATE_EMAIL) ? $configured : null;
    }

    public function maxPerMinute(): int
    {
        $val = (int) (Setting::getValue('mail_settings', [])['max_per_minute'] ?? 20);

        return max(1, $val);
    }

    public function maxPerDay(): int
    {
        $val = (int) (Setting::getValue('mail_settings', [])['max_per_day'] ?? 1500);

        return max(1, $val);
    }

    public function reminderLeadDays(): int
    {
        $val = (int) (Setting::getValue('mail_settings', [])['reminder_lead_days'] ?? 1);

        return max(1, min(7, $val));
    }

    public function appUrl(string $path = '/'): string
    {
        $base = rtrim((string) config('app.url', 'http://localhost'), '/');
        if (app()->isProduction() && str_starts_with($base, 'http://')) {
            $base = 'https://'.substr($base, 7);
        }

        return $base.'/'.ltrim($path, '/');
    }
}
