<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'batch_id',
    'source_table',
    'source_id',
    'original_disk',
    'original_path',
    'trash_path',
    'mime_type',
    'size_bytes',
    'sha256',
    'trashed_at',
    'restored_at',
    'purged_at',
    'created_at',
])]
class TrashFile extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_id' => 'integer',
            'size_bytes' => 'integer',
            'trashed_at' => 'datetime',
            'restored_at' => 'datetime',
            'purged_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
