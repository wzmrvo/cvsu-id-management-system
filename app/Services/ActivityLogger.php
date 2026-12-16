<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ActivityLogCheckpoint;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ActivityLogger
{
    private const string GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * Record an append-only, hash-chained audit event.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        string $action,
        ?User $actor = null,
        ?Model $subject = null,
        array $metadata = [],
        ?string $ip = null,
        ?string $userAgent = null,
    ): ActivityLog {
        return DB::transaction(function () use ($action, $actor, $subject, $metadata, $ip, $userAgent): ActivityLog {
            $latest = ActivityLog::withTrashed()->orderByDesc('id')->lockForUpdate()->first();
            $checkpointHash = $latest ? null : ActivityLogCheckpoint::query()->latest('id')->value('boundary_hash');
            $prevHash = $latest?->hash ?? $checkpointHash ?? self::GENESIS_HASH;
            $occurredAt = now();

            $subjectType = $subject ? $subject::class : null;
            $subjectId = $subject ? (string) ($subject->getAttribute('public_id') ?? $subject->getKey()) : null;
            $actorRole = $actor?->role?->value;

            $hash = $this->computeHash(
                prevHash: $prevHash,
                occurredAt: $occurredAt->copy()->utc()->toIso8601String(),
                actorId: $actor?->getKey(),
                actorRole: $actorRole,
                action: $action,
                subjectType: $subjectType,
                subjectId: $subjectId,
                metadata: $metadata,
            );

            return ActivityLog::query()->create([
                'occurred_at' => $occurredAt,
                'actor_id' => $actor?->getKey(),
                'actor_role' => $actorRole,
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'ip' => $ip,
                'user_agent' => $userAgent ? substr($userAgent, 0, 255) : null,
                'metadata' => $metadata,
                'prev_hash' => $prevHash,
                'hash' => $hash,
            ]);
        });
    }

    /**
     * Verify the full activity log hash chain integrity.
     */
    public function verifyChain(): bool
    {
        $expectedPrev = ActivityLogCheckpoint::query()->latest('id')->value('boundary_hash') ?? self::GENESIS_HASH;

        foreach (ActivityLog::withTrashed()->orderBy('id')->cursor() as $row) {
            if ($row->prev_hash !== $expectedPrev) {
                return false;
            }

            $expectedHash = $this->computeHash(
                prevHash: $row->prev_hash,
                occurredAt: $row->occurred_at->utc()->toIso8601String(),
                actorId: $row->actor_id,
                actorRole: $row->actor_role,
                action: $row->action,
                subjectType: $row->subject_type,
                subjectId: $row->subject_id,
                metadata: $row->metadata ?? [],
            );

            if (! hash_equals($expectedHash, $row->hash)) {
                return false;
            }

            $expectedPrev = $row->hash;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function computeHash(
        string $prevHash,
        string $occurredAt,
        ?int $actorId,
        ?string $actorRole,
        string $action,
        ?string $subjectType,
        ?string $subjectId,
        array $metadata,
    ): string {
        $payload = json_encode([
            'prev_hash' => $prevHash,
            'occurred_at' => $occurredAt,
            'actor_id' => $actorId,
            'actor_role' => $actorRole,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'metadata' => $metadata,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return hash('sha256', $payload);
    }
}
