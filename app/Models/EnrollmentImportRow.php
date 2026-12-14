<?php

namespace App\Models;

use App\Enums\ImportRowAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'import_id',
    'row_number',
    'student_number',
    'normalized',
    'action',
    'errors',
    'applied',
])]
class EnrollmentImportRow extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'normalized' => 'encrypted:array',
            'action' => ImportRowAction::class,
            'errors' => 'array',
            'applied' => 'boolean',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(EnrollmentImport::class, 'import_id');
    }
}
