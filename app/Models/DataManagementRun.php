<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'batch_id',
    'actor_id',
    'actor_role',
    'action',
    'category',
    'filters_json',
    'impact_counts_json',
    'snapshot_hash',
    'status',
    'archive_path',
    'archive_sha256',
    'reason',
    'error_message',
    'started_at',
    'finished_at',
    'created_at',
])]
class DataManagementRun extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filters_json' => 'array',
            'impact_counts_json' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Data management runs are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Data management runs are append-only and cannot be deleted.');
        });
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
