<?php

namespace App\Models;

use App\Enums\InboundEmailStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'message_id_header',
    'from_address',
    'matched_user_id',
    'thread_id',
    'status',
    'reason',
    'body',
    'received_at',
])]
class InboundEmail extends Model
{
    public const ?string UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => InboundEmailStatus::class,
            'received_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function matchedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'matched_user_id');
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(MessageThread::class, 'thread_id');
    }
}
