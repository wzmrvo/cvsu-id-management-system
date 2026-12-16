<?php

namespace App\Services\DataManagement;

use App\Models\DataManagementToken;
use App\Models\Setting;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ConfirmationService
{
    /**
     * Validate password, typed count phrase, and issue a one-time execution token.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function issueToken(
        User $actor,
        string $action,
        string $category,
        DataFilter $filter,
        array $snapshot,
        string $password,
        string $typedPhrase,
        bool $exportAcknowledged,
        ?string $ip,
        ?string $userAgent,
        ?string $archivePath = null,
        ?string $archiveSha256 = null,
    ): array {
        if (! Hash::check($password, (string) $actor->password)) {
            throw new DomainException('Your administrator password is incorrect.');
        }

        $total = (int) ($snapshot['total'] ?? 0);
        $expectedVerb = match ($action) {
            'restore' => 'RESTORE',
            'purge' => 'PURGE',
            'anonymize' => 'ANONYMIZE',
            default => 'TRASH',
        };

        $normalized = strtoupper(trim(preg_replace('/\s+/', ' ', $typedPhrase) ?? ''));
        $acceptedPhrases = [
            "{$expectedVerb} {$total}",
            "DELETE {$total}",
        ];

        if (! in_array($normalized, $acceptedPhrases, true)) {
            throw new DomainException("Confirmation phrase must exactly match \"{$expectedVerb} {$total}\".");
        }

        if ($action === 'purge' && ! $exportAcknowledged) {
            throw new DomainException('You must acknowledge backup/export before permanent deletion.');
        }

        $ttlMinutes = max(1, (int) (Setting::getValue('data.token_ttl_minutes')['value'] ?? 10));
        $rawToken = Str::random(64);

        $token = DataManagementToken::query()->create([
            'token_hash' => hash('sha256', $rawToken),
            'actor_id' => $actor->id,
            'action' => $action,
            'category' => $category,
            'filters_json' => $filter->toArray(),
            'snapshot_hash' => (string) $snapshot['snapshot_hash'],
            'impact_counts_json' => $snapshot['counts'] ?? [],
            'confirmed_count' => $total,
            'export_acknowledged' => $exportAcknowledged,
            'archive_path' => $archivePath,
            'archive_sha256' => $archiveSha256,
            'ip' => $ip,
            'user_agent' => $userAgent !== null ? Str::limit($userAgent, 512, '') : null,
            'expires_at' => now()->addMinutes($ttlMinutes),
            'created_at' => now(),
        ]);

        return [
            'token' => $rawToken,
            'expires_at' => $token->expires_at?->toIso8601String(),
        ];
    }

    public function consumeToken(
        User $actor,
        string $rawToken,
        ?string $ip,
        ?string $userAgent,
    ): DataManagementToken {
        $hash = hash('sha256', $rawToken);

        $token = DataManagementToken::query()
            ->where('token_hash', $hash)
            ->first();

        if (! $token) {
            throw new DomainException('Invalid confirmation token.');
        }

        if ($token->actor_id !== $actor->id) {
            throw new DomainException('This confirmation token belongs to another administrator.');
        }

        if ($token->isUsed()) {
            throw new DomainException('This confirmation token has already been used.');
        }

        if ($token->isExpired()) {
            throw new DomainException('This confirmation token has expired. Please preview and confirm again.');
        }

        if ($token->ip !== null && $ip !== null && $token->ip !== $ip) {
            throw new DomainException('Session IP changed since confirmation. Please confirm again.');
        }

        $trimmedUa = $userAgent !== null ? Str::limit($userAgent, 512, '') : null;
        if ($token->user_agent !== null && $trimmedUa !== null && $token->user_agent !== $trimmedUa) {
            throw new DomainException('Browser session changed since confirmation. Please confirm again.');
        }

        $updated = DataManagementToken::query()
            ->where('id', $token->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        if ($updated !== 1) {
            throw new DomainException('This confirmation token was already consumed.');
        }

        return $token->refresh();
    }
}
