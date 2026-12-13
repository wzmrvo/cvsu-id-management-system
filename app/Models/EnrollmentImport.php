<?php

namespace App\Models;

use Database\Factories\EnrollmentImportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'filename',
    'status',
    'dry_run',
    'rows_total',
    'rows_ok',
    'rows_failed',
    'errors',
    'imported_by',
])]
class EnrollmentImport extends Model
{
    /** @use HasFactory<EnrollmentImportFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dry_run' => 'boolean',
            'errors' => 'array',
        ];
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function records(): HasMany
    {
        return $this->hasMany(EnrollmentRecord::class, 'import_id');
    }
}
