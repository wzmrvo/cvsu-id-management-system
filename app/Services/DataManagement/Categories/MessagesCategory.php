<?php

namespace App\Services\DataManagement\Categories;

use App\Enums\MessageThreadStatus;
use App\Services\DataManagement\DataFilter;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class MessagesCategory extends BaseTrashCategory
{
    public function key(): string
    {
        return 'messages';
    }

    public function label(): string
    {
        return 'Messages & Announcements';
    }

    public function description(): string
    {
        return 'Closed message threads, their messages, and old announcements (open threads excluded unless selected).';
    }

    public function primaryTable(): string
    {
        return 'message_threads';
    }

    public function preview(string $action, DataFilter $filter, int $actorId): array
    {
        $threadIds = $this->matchingQuery($action, $filter)->pluck('id')->all();
        $count = count($threadIds);
        $messageCount = $threadIds !== [] ? DB::table('messages')->whereIn('thread_id', $threadIds)->count() : 0;

        $samples = DB::table('message_threads')
            ->whereIn('id', array_slice($threadIds, 0, 5))
            ->get(['id', 'subject', 'status'])
            ->map(fn (object $r): array => [
                'table' => 'message_threads',
                'id' => (int) $r->id,
                'label' => "{$r->subject} ({$r->status})",
            ])
            ->all();

        return [
            'counts' => [
                'message_threads' => $count,
                'messages' => $messageCount,
            ],
            'excluded' => [],
            'excluded_reasons' => [
                'Open message threads are excluded unless Include Open Threads is checked.',
            ],
            'samples' => $samples,
            'estimated_bytes' => ($count * 512) + ($messageCount * 1024),
            'total' => $count,
        ];
    }

    public function execute(string $action, DataFilter $filter, int $actorId, string $reason, string $batchId): array
    {
        $threadIds = $this->matchingQuery($action, $filter)->pluck('id')->all();
        $messageIds = $threadIds !== []
            ? DB::table('messages')->whereIn('thread_id', $threadIds)->pluck('id')->all()
            : [];

        if ($action === 'trash') {
            $trashedMessages = $this->trashByIds('messages', $messageIds, $actorId, $reason, $batchId);
            $trashedThreads = $this->trashByIds('message_threads', $threadIds, $actorId, $reason, $batchId);

            return [
                'affected' => ['message_threads' => $trashedThreads, 'messages' => $trashedMessages],
                'total' => $trashedThreads,
            ];
        }

        if ($action === 'restore') {
            $restoredThreads = $this->restoreByIds('message_threads', $threadIds);
            if ($threadIds !== []) {
                DB::table('message_threads')->whereIn('id', $threadIds)->update(['hidden_by_user_ids' => null]);
            }
            $restoredMessages = $this->restoreByIds('messages', $messageIds);

            return [
                'affected' => ['message_threads' => $restoredThreads, 'messages' => $restoredMessages],
                'total' => $restoredThreads,
            ];
        }

        if ($messageIds !== []) {
            DB::table('message_recipients')->whereIn('message_id', $messageIds)->delete();
            DB::table('announcements')->whereIn('message_id', $messageIds)->delete();
            DB::table('inbound_emails')->whereIn('message_id', $messageIds)->update(['message_id' => null]);
        }

        if ($threadIds !== []) {
            DB::table('inbound_emails')->whereIn('thread_id', $threadIds)->update(['thread_id' => null]);
        }

        $purgedMessages = $this->purgeTrashedByIds('messages', $messageIds);
        $purgedThreads = $this->purgeTrashedByIds('message_threads', $threadIds);

        return [
            'affected' => ['message_threads' => $purgedThreads, 'messages' => $purgedMessages],
            'total' => $purgedThreads,
        ];
    }

    private function matchingQuery(string $action, DataFilter $filter): Builder
    {
        $query = DB::table('message_threads');

        if ($action === 'trash') {
            $query->whereNull('deleted_at');
            $filter->applyDateColumn($query, 'created_at', $this->retentionFloorDays());

            if (! $filter->includeOpen) {
                $query->where('status', '!=', MessageThreadStatus::Open->value);
            }
        } else {
            $query->whereNotNull('deleted_at');
            $this->applyBatchFilter($query, $filter);
        }

        return $query;
    }
}
