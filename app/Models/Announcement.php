<?php

namespace App\Models;

use App\Enums\AnnouncementStatus;
use App\Models\Concerns\HasPublicUlid;
use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'public_id',
    'message_id',
    'audience_filter',
    'recipient_count_at_send',
    'sent_count',
    'confirmed_by',
    'confirmed_at',
    'contains_no_personal_data',
    'scheduled_at',
    'status',
])]
class Announcement extends Model
{
    use HasPublicUlid, Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience_filter' => 'array',
            'recipient_count_at_send' => 'integer',
            'sent_count' => 'integer',
            'confirmed_at' => 'datetime',
            'contains_no_personal_data' => 'boolean',
            'scheduled_at' => 'datetime',
            'status' => AnnouncementStatus::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
