<?php

namespace App\Models;

use Database\Factories\CardTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name',
    'version',
    'is_active',
    'official_confirmed',
    'width_mm',
    'height_mm',
    'dpi',
    'layout',
    'created_by',
])]
class CardTemplate extends Model
{
    /** @use HasFactory<CardTemplateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'official_confirmed' => 'boolean',
            'width_mm' => 'decimal:2',
            'height_mm' => 'decimal:2',
            'layout' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
