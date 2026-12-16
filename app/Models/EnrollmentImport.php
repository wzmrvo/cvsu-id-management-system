<?php

namespace App\Models;

use App\Enums\ImportOperation;
use App\Models\Concerns\Trashable;
use Database\Factories\EnrollmentImportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'filename',
    'operation',
    'mapping_profile_id',
    'file_sha256',
    'stored_path',
    'status',
    'dry_run',
    'rows_total',
    'rows_ok',
    'rows_failed',
    'counts_new',
    'counts_updated',
    'counts_unchanged',
    'counts_invalid',
    'counts_duplicate_in_file',
    'counts_conflicts',
    'counts_missing_from_file',
    'counts_removed',
    'previewed_at',
    'confirmed_by',
    'confirmed_at',
    'rolled_back_by',
    'rolled_back_at',
    'remove_target_status',
    'note',
    'errors',
    'imported_by',
])]
class EnrollmentImport extends Model
{
    /** @use HasFactory<EnrollmentImportFactory> */
    use HasFactory, Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'operation' => ImportOperation::class,
            'dry_run' => 'boolean',
            'errors' => 'array',
            'previewed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'rolled_back_at' => 'datetime',
        ];
    }

    public function mappingProfile(): BelongsTo
    {
        return $this->belongsTo(ImportMappingProfile::class, 'mapping_profile_id');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(EnrollmentImportRow::class, 'import_id');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(EnrollmentRecordChange::class, 'import_id');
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
