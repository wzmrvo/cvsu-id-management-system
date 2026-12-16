<?php

namespace App\Services\Auth;

use App\Mail\EmailOtpCodeMail;
use App\Models\EmailOtpCode;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Mail;

class EmailOtpService
{
    public const int TTL_MINUTES = 10;

    public const int MAX_ATTEMPTS = 5;

    public function send(User $user, string $purpose): string
    {
        $email = strtolower(trim((string) $user->email));

        // Invalidate previous unused codes for this email & purpose
        EmailOtpCode::query()
            ->where('email', $email)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $rawCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailOtpCode::query()->create([
            'user_id' => $user->id,
            'email' => $email,
            'purpose' => $purpose,
            'code_hash' => hash('sha256', $rawCode),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'created_at' => now(),
        ]);

        $purposeLabel = match ($purpose) {
            'change_password' => 'password change',
            default => 'password reset',
        };

        Mail::to($email)->send(new EmailOtpCodeMail(
            code: $rawCode,
            purposeLabel: $purposeLabel,
            recipientName: (string) ($user->name ?: 'User'),
            ttlMinutes: self::TTL_MINUTES,
        ));

        return $rawCode;
    }

    public function verifyAndConsume(string $email, string $purpose, string $code): EmailOtpCode
    {
        $normalizedEmail = strtolower(trim($email));
        $normalizedCode = preg_replace('/\s+/', '', trim($code)) ?? '';

        $record = EmailOtpCode::query()
            ->where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if ($record === null) {
            throw new DomainException('No active verification code found. Please request a new 6-digit code.');
        }

        if ($record->expires_at->isPast()) {
            throw new DomainException('This verification code has expired. Please request a new 6-digit code.');
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            throw new DomainException('Too many incorrect code attempts. Please request a new 6-digit code.');
        }

        if (! hash_equals($record->code_hash, hash('sha256', $normalizedCode))) {
            $record->increment('attempts');
            throw new DomainException('The 6-digit verification code is incorrect.');
        }

        $record->update(['used_at' => now()]);

        return $record;
    }
}
