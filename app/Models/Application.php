<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\ApplicationType;
use App\Models\Concerns\HasPublicUlid;
use App\Models\Concerns\Trashable;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'public_id',
    'user_id',
    'student_number',
    'type',
    'status',
    'submitted_at',
    'correction_round',
    'correction_deadline_at',
    'enrollment_record_id',
    'mismatch_flags',
    'cashier_or_number',
    'last_name',
    'first_name',
    'middle_name',
    'academic_year',
    'semester',
    'program',
    'year_level',
    'sex',
    'blood_type',
    'province',
    'city_municipality',
    'barangay',
    'street_address',
    'guardian_name',
    'guardian_contact',
    'spot_edited_by',
    'spot_edited_at',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory, HasPublicUlid, Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ApplicationType::class,
            'status' => ApplicationStatus::class,
            'submitted_at' => 'datetime',
            'correction_deadline_at' => 'datetime',
            'mismatch_flags' => 'array',
            'street_address' => 'encrypted',
            'guardian_name' => 'encrypted',
            'guardian_contact' => 'encrypted',
            'spot_edited_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrollmentRecord(): BelongsTo
    {
        return $this->belongsTo(EnrollmentRecord::class);
    }

    public function spotEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'spot_edited_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(VerificationReview::class);
    }

    public function photoEnhancements(): HasMany
    {
        return $this->hasMany(PhotoEnhancement::class);
    }

    public function claimSchedules(): HasMany
    {
        return $this->hasMany(ClaimSchedule::class);
    }

    public function activeSchedule(): HasOne
    {
        return $this->hasOne(ClaimSchedule::class)->whereNotNull('active_key');
    }

    public function claim(): HasOne
    {
        return $this->hasOne(Claim::class);
    }

    public function printJobs(): HasMany
    {
        return $this->hasMany(PrintJob::class);
    }
}
