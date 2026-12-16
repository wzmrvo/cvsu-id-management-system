<?php

namespace App\Models;

use App\Enums\EnhancementStatus;
use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'application_id',
    'source_document_id',
    'result_document_id',
    'requested_by',
    'instruction',
    'operations',
    'provider',
    'status',
    'accepted_by',
    'accepted_at',
])]
class PhotoEnhancement extends Model
{
    use Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'operations' => 'array',
            'status' => EnhancementStatus::class,
            'accepted_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(ApplicationDocument::class, 'source_document_id');
    }

    public function resultDocument(): BelongsTo
    {
        return $this->belongsTo(ApplicationDocument::class, 'result_document_id');
    }
}
