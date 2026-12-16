<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Database\Factories\EnrollmentRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
    'source',
    'manual_fields',
    'last_import_id',
    'last_seen_at',
    'first_seen_import_id',
    'minimized_at',
])]
class EnrollmentRecord extends Model
{
    /** @use HasFactory<EnrollmentRecordFactory> */
    use HasFactory, Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'address' => 'encrypted',
            'guardian_name' => 'encrypted',
            'guardian_contact' => 'encrypted',
            'manual_fields' => 'array',
            'last_seen_at' => 'datetime',
            'minimized_at' => 'datetime',
        ];
    }

    public function accountSetting(): HasOne
    {
        return $this->hasOne(StudentAccountSetting::class, 'student_number', 'student_number');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(EnrollmentRecordChange::class);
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
