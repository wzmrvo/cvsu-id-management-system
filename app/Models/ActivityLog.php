<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'occurred_at',
    'actor_id',
    'actor_role',
    'action',
    'subject_type',
    'subject_id',
    'ip',
    'user_agent',
    'metadata',
    'prev_hash',
    'hash',
])]
class ActivityLog extends Model
{
    use Trashable;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Activity logs are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Activity logs are append-only and cannot be deleted.');
        });
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
