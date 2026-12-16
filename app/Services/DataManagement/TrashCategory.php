<?php

namespace App\Services\DataManagement;

interface TrashCategory
{
    public function key(): string;

    public function label(): string;

    public function description(): string;

    public function primaryTable(): string;

    public function retentionFloorDays(): int;

    public function supportsAnonymize(): bool;

    /**
     * Build a preview of matching records and exclusions for an action (trash, restore, purge, anonymize).
     *
     * @return array{
     *   counts: array<string, int>,
     *   excluded: array<string, int>,
     *   excluded_reasons: list<string>,
     *   samples: list<array{table: string, id: int|string, label: string}>,
     *   estimated_bytes: int,
     *   total: int
     * }
     */
    public function preview(string $action, DataFilter $filter, int $actorId): array;

    /**
     * Execute the action (trash, restore, purge, anonymize) for this category.
     *
     * @return array{affected: array<string, int>, total: int}
     */
    public function execute(string $action, DataFilter $filter, int $actorId, string $reason, string $batchId): array;
}
