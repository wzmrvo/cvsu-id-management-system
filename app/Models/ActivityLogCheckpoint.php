<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'boundary_log_id',
    'boundary_occurred_at',
    'boundary_hash',
    'purged_count',
    'archive_path',
    'archive_sha256',
    'actor_id',
    'reason',
    'created_at',
])]
class ActivityLogCheckpoint extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'boundary_log_id' => 'integer',
            'boundary_occurred_at' => 'datetime',
            'purged_count' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Activity log checkpoints are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Activity log checkpoints are append-only and cannot be deleted.');
        });
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
