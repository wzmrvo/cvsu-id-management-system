<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'import_id',
    'enrollment_record_id',
    'action',
    'before',
    'after',
    'source',
    'created_by',
    'created_at',
])]
class EnrollmentRecordChange extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'before' => 'encrypted:array',
            'after' => 'encrypted:array',
            'created_at' => 'datetime',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(EnrollmentImport::class, 'import_id');
    }

    public function enrollmentRecord(): BelongsTo
    {
        return $this->belongsTo(EnrollmentRecord::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
