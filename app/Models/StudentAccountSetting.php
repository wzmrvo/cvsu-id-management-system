<?php

namespace App\Models;

use App\Enums\AcademicStatus;
use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_number',
    'user_id',
    'student_type_code',
    'irregular_reason_code',
    'declared_type_code',
    'declared_reason_code',
    'declared_at',
    'year_level',
    'expected_graduation_year',
    'expected_graduation_source',
    'academic_status',
    'status_changed_at',
    'status_changed_by',
    'status_reason',
    'identity_flag',
    'type_confirmation_status',
    'type_confirmed_at',
    'type_confirmed_by',
    'type_confirmation_remarks',
    'staff_notes',
])]
class StudentAccountSetting extends Model
{
    use Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'declared_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'type_confirmed_at' => 'datetime',
            'expected_graduation_year' => 'integer',
            'academic_status' => AcademicStatus::class,
            'staff_notes' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusChanger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(StudentAccountChange::class);
    }
}
