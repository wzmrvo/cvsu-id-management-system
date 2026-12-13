<?php

namespace App\Models;

use Database\Factories\EnrollmentRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_number',
    'last_name',
    'first_name',
    'middle_name',
    'sex',
    'program',
    'year_level',
    'section',
    'email',
    'academic_year',
    'semester',
    'blood_type',
    'address',
    'guardian_name',
    'guardian_contact',
    'import_id',
    'source_hash',
])]
class EnrollmentRecord extends Model
{
    /** @use HasFactory<EnrollmentRecordFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'address' => 'encrypted',
            'guardian_name' => 'encrypted',
            'guardian_contact' => 'encrypted',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(EnrollmentImport::class, 'import_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
