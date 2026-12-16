<?php

namespace App\Models;

use App\Enums\SecondVerificationStatus;
use App\Models\Concerns\Trashable;
use Database\Factories\ClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'application_id',
    'claim_schedule_id',
    'second_verification',
    'info_check_passed',
    'verified_by',
    'verified_at',
    'face_document_id',
    'signature_document_id',
    'signature_attempts',
    'print_job_id',
    'claimed_at',
    'claimed_by',
])]
class Claim extends Model
{
    /** @use HasFactory<ClaimFactory> */
    use HasFactory, Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'second_verification' => SecondVerificationStatus::class,
            'info_check_passed' => 'boolean',
            'verified_at' => 'datetime',
            'claimed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ClaimSchedule::class, 'claim_schedule_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function faceDocument(): BelongsTo
    {
        return $this->belongsTo(ApplicationDocument::class, 'face_document_id');
    }

    public function signatureDocument(): BelongsTo
    {
        return $this->belongsTo(ApplicationDocument::class, 'signature_document_id');
    }

    public function printJob(): BelongsTo
    {
        return $this->belongsTo(PrintJob::class);
    }

    public function claimer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }
}
