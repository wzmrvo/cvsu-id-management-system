<?php

namespace App\Models;

use App\Enums\ClaimScheduleStatus;
use App\Models\Concerns\Trashable;
use Database\Factories\ClaimScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'application_id',
    'claiming_slot_id',
    'reference_no',
    'status',
    'attempt_no',
    'previous_schedule_id',
    'active_key',
    'held_at',
    'issued_at',
    'revoked_at',
    'revoked_reason',
])]
class ClaimSchedule extends Model
{
    /** @use HasFactory<ClaimScheduleFactory> */
    use HasFactory, Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ClaimScheduleStatus::class,
            'held_at' => 'datetime',
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function claimingSlot(): BelongsTo
    {
        return $this->belongsTo(ClaimingSlot::class);
    }

    public function previousSchedule(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_schedule_id');
    }
}
