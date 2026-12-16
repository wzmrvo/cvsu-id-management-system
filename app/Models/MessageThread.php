<?php

namespace App\Models;

use App\Enums\MessageCategory;
use App\Enums\MessageThreadKind;
use App\Enums\MessageThreadStatus;
use App\Models\Concerns\HasPublicUlid;
use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'public_id',
    'subject',
    'category',
    'application_id',
    'kind',
    'created_by',
    'status',
    'assigned_to',
    'last_message_at',
    'closed_at',
    'hidden_by_user_ids',
])]
class MessageThread extends Model
{
    use HasFactory, HasPublicUlid, Trashable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => MessageCategory::class,
            'kind' => MessageThreadKind::class,
            'status' => MessageThreadStatus::class,
            'last_message_at' => 'datetime',
            'closed_at' => 'datetime',
            'hidden_by_user_ids' => 'array',
        ];
    }

    public function scopeVisibleTo(Builder $query, int $userId): Builder
    {
        return $query->where(function ($q) use ($userId): void {
            $q->whereNull('hidden_by_user_ids')
                ->orWhereJsonDoesntContain('hidden_by_user_ids', $userId);
        });
    }

    public function hideForUser(User $user): void
    {
        $ids = array_values(array_unique(array_map('intval', $this->hidden_by_user_ids ?? [])));
        if (! in_array((int) $user->id, $ids, true)) {
            $ids[] = (int) $user->id;
            $this->update(['hidden_by_user_ids' => $ids]);
        }
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'thread_id')->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class, 'thread_id')->latestOfMany('id');
    }
}
