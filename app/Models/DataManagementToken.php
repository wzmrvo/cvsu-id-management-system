<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'token_hash',
    'actor_id',
    'action',
    'category',
    'filters_json',
    'snapshot_hash',
    'impact_counts_json',
    'confirmed_count',
    'export_acknowledged',
    'archive_path',
    'archive_sha256',
    'ip',
    'user_agent',
    'expires_at',
    'used_at',
    'created_at',
])]
class DataManagementToken extends Model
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
            'confirmed_count' => 'integer',
            'export_acknowledged' => 'boolean',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }
}
