<?php

namespace App\Models;

use App\Enums\ReviewDecision;
use App\Models\Concerns\Trashable;
use Database\Factories\VerificationReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'application_id',
    'reviewer_id',
    'round',
    'decision',
    'remarks',
    'checklist',
    'decided_at',
])]
class VerificationReview extends Model
{
    /** @use HasFactory<VerificationReviewFactory> */
    use HasFactory, Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decision' => ReviewDecision::class,
            'checklist' => 'array',
            'decided_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
