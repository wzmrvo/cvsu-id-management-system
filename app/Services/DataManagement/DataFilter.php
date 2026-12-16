<?php

namespace App\Services\DataManagement;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;

class DataFilter
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $preset = 'older_than_90d',
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly ?string $academicYear = null,
        public readonly ?string $batchId = null,
        public readonly bool $includeOpen = false,
        public readonly bool $includeLinked = false,
        public readonly bool $overrideFloor = false,
        public readonly ?string $overrideReason = null,
        public readonly array $raw = [],
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        return new self(
            preset: (string) ($input['preset'] ?? 'older_than_90d'),
            dateFrom: isset($input['date_from']) && $input['date_from'] !== '' ? (string) $input['date_from'] : null,
            dateTo: isset($input['date_to']) && $input['date_to'] !== '' ? (string) $input['date_to'] : null,
            academicYear: isset($input['academic_year']) && $input['academic_year'] !== '' ? (string) $input['academic_year'] : null,
            batchId: isset($input['batch_id']) && $input['batch_id'] !== '' ? (string) $input['batch_id'] : null,
            includeOpen: (bool) ($input['include_open'] ?? false),
            includeLinked: (bool) ($input['include_linked'] ?? false),
            overrideFloor: (bool) ($input['override_floor'] ?? false),
            overrideReason: isset($input['override_reason']) && $input['override_reason'] !== '' ? (string) $input['override_reason'] : null,
            raw: $input,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'preset' => $this->preset,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'academic_year' => $this->academicYear,
            'batch_id' => $this->batchId,
            'include_open' => $this->includeOpen,
            'include_linked' => $this->includeLinked,
            'override_floor' => $this->overrideFloor,
            'override_reason' => $this->overrideReason,
        ];
    }

    /**
     * Resolve UTC cutoff/bounds from Asia/Manila filter settings.
     *
     * @return array{before: ?Carbon, from: ?Carbon, to: ?Carbon}
     */
    public function resolveBounds(?int $floorDays = null): array
    {
        $tz = 'Asia/Manila';
        $nowManila = Carbon::now($tz);

        $before = match ($this->preset) {
            'older_than_7d' => $nowManila->copy()->subDays(7)->utc(),
            'older_than_30d' => $nowManila->copy()->subDays(30)->utc(),
            'older_than_90d' => $nowManila->copy()->subDays(90)->utc(),
            'older_than_180d' => $nowManila->copy()->subDays(180)->utc(),
            'older_than_1y' => $nowManila->copy()->subYear()->utc(),
            'older_than_3y' => $nowManila->copy()->subYears(3)->utc(),
            'older_than_5y' => $nowManila->copy()->subYears(5)->utc(),
            default => null,
        };

        $from = null;
        $to = null;

        if ($this->preset === 'date_range') {
            if ($this->dateFrom !== null) {
                $from = Carbon::parse($this->dateFrom, $tz)->startOfDay()->utc();
            }

            if ($this->dateTo !== null) {
                $to = Carbon::parse($this->dateTo, $tz)->endOfDay()->utc();
            }
        }

        if ($this->preset === 'all_eligible') {
            return [
                'before' => null,
                'from' => null,
                'to' => null,
            ];
        }

        if ($floorDays !== null && $floorDays > 0 && ! ($this->overrideFloor && config('data_management.allow_floor_override'))) {
            $floorCutoff = $nowManila->copy()->subDays($floorDays)->utc();

            if ($before === null || $before->greaterThan($floorCutoff)) {
                if ($this->preset !== 'batch_id' && $this->preset !== 'date_range') {
                    $before = $floorCutoff;
                } elseif ($this->preset === 'date_range' && ($to === null || $to->greaterThan($floorCutoff))) {
                    $to = $floorCutoff;
                }
            }
        }

        return [
            'before' => $before,
            'from' => $from,
            'to' => $to,
        ];
    }

    public function applyDateColumn(Builder $query, string $column, ?int $floorDays = null): Builder
    {
        $bounds = $this->resolveBounds($floorDays);

        if ($bounds['before'] !== null) {
            $query->where($column, '<', $bounds['before']);
        }

        if ($bounds['from'] !== null) {
            $query->where($column, '>=', $bounds['from']);
        }

        if ($bounds['to'] !== null) {
            $query->where($column, '<=', $bounds['to']);
        }

        return $query;
    }
}
