<?php

namespace App\Services\DataManagement\Categories;

use App\Services\DataManagement\DataFilter;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class NotificationsCategory extends BaseTrashCategory
{
    public function key(): string
    {
        return 'notifications';
    }

    public function label(): string
    {
        return 'Notifications & Delivery Logs';
    }

    public function description(): string
    {
        return 'In-app database notifications and email delivery log entries.';
    }

    public function primaryTable(): string
    {
        return 'notifications';
    }

    /**
     * @return list<string>
     */
    public function allTables(): array
    {
        return ['notifications', 'notification_logs'];
    }

    public function preview(string $action, DataFilter $filter, int $actorId): array
    {
        $notifIds = $this->matchingNotifQuery($action, $filter)->pluck('id')->all();
        $logIds = $this->matchingLogQuery($action, $filter)->pluck('id')->all();
        $total = count($notifIds) + count($logIds);

        $samples = DB::table('notification_logs')
            ->whereIn('id', array_slice($logIds, 0, 5))
            ->get(['id', 'template', 'status'])
            ->map(fn (object $r): array => [
                'table' => 'notification_logs',
                'id' => (int) $r->id,
                'label' => "{$r->template} ({$r->status})",
            ])
            ->all();

        return [
            'counts' => [
                'notifications' => count($notifIds),
                'notification_logs' => count($logIds),
            ],
            'excluded' => [],
            'excluded_reasons' => [],
            'samples' => $samples,
            'estimated_bytes' => $total * 512,
            'total' => $total,
        ];
    }

    public function execute(string $action, DataFilter $filter, int $actorId, string $reason, string $batchId): array
    {
        $notifIds = $this->matchingNotifQuery($action, $filter)->pluck('id')->all();
        $logIds = $this->matchingLogQuery($action, $filter)->pluck('id')->all();

        if ($action === 'trash') {
            $n = $this->trashByIds('notifications', $notifIds, $actorId, $reason, $batchId);
            $l = $this->trashByIds('notification_logs', $logIds, $actorId, $reason, $batchId);

            return ['affected' => ['notifications' => $n, 'notification_logs' => $l], 'total' => $n + $l];
        }

        if ($action === 'restore') {
            $n = $this->restoreByIds('notifications', $notifIds);
            $l = $this->restoreByIds('notification_logs', $logIds);

            return ['affected' => ['notifications' => $n, 'notification_logs' => $l], 'total' => $n + $l];
        }

        $n = $this->purgeTrashedByIds('notifications', $notifIds);
        $l = $this->purgeTrashedByIds('notification_logs', $logIds);

        return ['affected' => ['notifications' => $n, 'notification_logs' => $l], 'total' => $n + $l];
    }

    private function matchingNotifQuery(string $action, DataFilter $filter): Builder
    {
        $query = DB::table('notifications');

        if ($action === 'trash') {
            $query->whereNull('deleted_at');
            $filter->applyDateColumn($query, 'created_at', $this->retentionFloorDays());
        } else {
            $query->whereNotNull('deleted_at');
            $this->applyBatchFilter($query, $filter);
        }

        return $query;
    }

    private function matchingLogQuery(string $action, DataFilter $filter): Builder
    {
        $query = DB::table('notification_logs');

        if ($action === 'trash') {
            $query->whereNull('deleted_at');
            $filter->applyDateColumn($query, 'created_at', $this->retentionFloorDays());
        } else {
            $query->whereNotNull('deleted_at');
            $this->applyBatchFilter($query, $filter);
        }

        return $query;
    }
}
