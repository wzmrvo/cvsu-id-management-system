<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Database\Factories\ClaimingSlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'slot_date',
    'academic_year',
    'semester',
    'starts_at',
    'ends_at',
    'label',
    'capacity',
    'booked_count',
    'is_open',
    'blocked_reason',
    'created_by',
])]
class ClaimingSlot extends Model
{
    /** @use HasFactory<ClaimingSlotFactory> */
    use HasFactory, Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ClaimSchedule::class);
    }

    public function remainingCapacity(): int
    {
        return max(0, $this->capacity - $this->booked_count);
    }
}
