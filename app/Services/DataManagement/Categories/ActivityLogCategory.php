<?php

namespace App\Services\DataManagement\Categories;

use App\Services\DataManagement\ActivityLogMaintenance;
use App\Services\DataManagement\DataFilter;

class ActivityLogCategory extends BaseTrashCategory
{
    public function __construct(private readonly ActivityLogMaintenance $maintenance) {}

    public function key(): string
    {
        return 'activity_log';
    }

    public function label(): string
    {
        return 'Activity Logs (Hash-Chained)';
    }

    public function description(): string
    {
        return 'Old activity log entries archived to gzip NDJSON with hash-chain checkpoints before contiguous purge.';
    }

    public function primaryTable(): string
    {
        return 'activity_logs';
    }

    public function preview(string $action, DataFilter $filter, int $actorId): array
    {
        return $this->maintenance->preview($action, $filter, $this->retentionFloorDays());
    }

    public function execute(string $action, DataFilter $filter, int $actorId, string $reason, string $batchId): array
    {
        return $this->maintenance->execute($action, $filter, $actorId, $reason, $batchId, $this->retentionFloorDays());
    }
}
