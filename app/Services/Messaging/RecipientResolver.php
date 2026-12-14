<?php

namespace App\Services\Messaging;

use App\Enums\ApprovalStatus;
use App\Enums\ConsentPurpose;
use App\Models\Consent;
use App\Models\User;
use App\Services\Legal\ConsentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

class RecipientResolver
{
    public function __construct(private readonly ConsentService $consentService) {}

    /**
     * Build a deduplicated query of active, approved recipients matching the audience filter.
     *
     * @param  array<string, mixed>  $filter
     * @return Builder<User>
     */
    public function queryForFilter(array $filter): Builder
    {
        $query = User::query()
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved->value);

        $roles = array_filter((array) ($filter['roles'] ?? []));
        if ($roles !== []) {
            $query->whereIn('role', $roles);
        } else {
            $query->where('role', 'student');
        }

        $program = trim((string) ($filter['program'] ?? ''));
        $yearLevel = trim((string) ($filter['year_level'] ?? ''));
        $appStatus = trim((string) ($filter['application_status'] ?? ''));
        $slotDate = trim((string) ($filter['slot_date'] ?? ''));
        $batch = trim((string) ($filter['batch'] ?? ''));

        if ($program !== '' || $yearLevel !== '' || $appStatus !== '' || $slotDate !== '' || $batch !== '') {
            $query->whereHas('applications', function (Builder $appQuery) use ($program, $yearLevel, $appStatus, $slotDate, $batch): void {
                if ($program !== '') {
                    $appQuery->where('program', 'like', "%{$program}%");
                }
                if ($yearLevel !== '') {
                    $appQuery->where('year_level', $yearLevel);
                }
                if ($appStatus !== '') {
                    $appQuery->where('status', $appStatus);
                }
                if ($slotDate !== '' || $batch !== '') {
                    $appQuery->whereHas('activeSchedule.claimingSlot', function (Builder $slotQuery) use ($slotDate, $batch): void {
                        if ($slotDate !== '') {
                            $slotQuery->where('slot_date', $slotDate);
                        }
                        if ($batch !== '') {
                            $slotQuery->where('label', $batch);
                        }
                    });
                }
            });
        }

        return $query->distinct()->orderBy('id');
    }

    /**
     * Stream recipients in chunks to avoid loading thousands of models into memory.
     *
     * @param  array<string, mixed>  $filter
     * @return LazyCollection<int, User>
     */
    public function stream(array $filter, int $chunkSize = 200): LazyCollection
    {
        return $this->queryForFilter($filter)->lazyById($chunkSize);
    }

    /**
     * Return recipient count and first few masked names for confirmation preview.
     *
     * @param  array<string, mixed>  $filter
     * @return array{count: int, sample: list<string>}
     */
    public function preview(array $filter): array
    {
        $query = $this->queryForFilter($filter);
        $count = (clone $query)->count();

        $sample = (clone $query)
            ->limit(5)
            ->get(['name'])
            ->map(fn (User $u): string => $this->maskName($u->name))
            ->values()
            ->all();

        return [
            'count' => $count,
            'sample' => $sample,
        ];
    }

    public function canReceiveOptionalAnnouncementEmail(User $user): bool
    {
        if (! $user->isStudent()) {
            return true;
        }

        // Respect student email_notifications consent if they have explicitly withdrawn or never granted when consent exists
        $hasAnyRecord = Consent::query()
            ->where('user_id', $user->id)
            ->where('purpose', ConsentPurpose::EmailNotifications->value)
            ->exists();

        if (! $hasAnyRecord) {
            return false;
        }

        return $this->consentService->hasValidConsent($user, ConsentPurpose::EmailNotifications);
    }

    private function maskName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $masked = array_map(function (string $part): string {
            if (mb_strlen($part) <= 1) {
                return $part;
            }

            return mb_substr($part, 0, 1).str_repeat('*', min(4, mb_strlen($part) - 1));
        }, $parts);

        return implode(' ', $masked);
    }
}
