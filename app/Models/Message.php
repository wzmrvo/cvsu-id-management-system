<?php

namespace App\Models;

use App\Enums\MessageEmailStatus;
use App\Enums\MessageSource;
use App\Models\Concerns\HasPublicUlid;
use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

#[Fillable([
    'public_id',
    'thread_id',
    'sender_id',
    'sender_role',
    'body',
    'is_system',
    'email_status',
    'source',
    'hidden_at',
    'hidden_by',
    'hidden_reason',
])]
class Message extends Model
{
    use HasFactory, HasPublicUlid, Trashable;

    public const ?string UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (Message $message): void {
            $allowed = ['email_status', 'hidden_at', 'hidden_by', 'hidden_reason'];
            $dirty = array_keys($message->getDirty());
            if (array_diff($dirty, $allowed) !== []) {
                throw new LogicException('Messages are immutable and cannot be edited.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Messages cannot be hard-deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'email_status' => MessageEmailStatus::class,
            'source' => MessageSource::class,
            'hidden_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(MessageThread::class, 'thread_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class, 'message_id');
    }

    public function announcement(): HasOne
    {
        return $this->hasOne(Announcement::class, 'message_id');
    }
}
