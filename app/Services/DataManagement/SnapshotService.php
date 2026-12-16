<?php

namespace App\Services\DataManagement;

class SnapshotService
{
    public function __construct(private readonly TrashCategoryRegistry $registry) {}

    /**
     * @return array{
     *   category: string,
     *   action: string,
     *   counts: array<string, int>,
     *   excluded: array<string, int>,
     *   excluded_reasons: list<string>,
     *   samples: list<array{table: string, id: int|string, label: string}>,
     *   estimated_bytes: int,
     *   total: int,
     *   snapshot_hash: string
     * }
     */
    public function build(string $categoryKey, string $action, DataFilter $filter, int $actorId): array
    {
        $category = $this->registry->get($categoryKey);
        $preview = $category->preview($action, $filter, $actorId);

        $counts = $preview['counts'];
        ksort($counts);

        $payload = json_encode([
            'category' => $categoryKey,
            'action' => $action,
            'filter' => $filter->toArray(),
            'counts' => $counts,
            'total' => $preview['total'],
        ], JSON_UNESCAPED_SLASHES);

        return [
            'category' => $categoryKey,
            'action' => $action,
            'counts' => $counts,
            'excluded' => $preview['excluded'],
            'excluded_reasons' => $preview['excluded_reasons'],
            'samples' => $preview['samples'],
            'estimated_bytes' => $preview['estimated_bytes'],
            'total' => $preview['total'],
            'snapshot_hash' => hash('sha256', (string) $payload),
        ];
    }
}
