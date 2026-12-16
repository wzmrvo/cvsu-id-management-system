<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Concerns\HasPublicUlid;
use App\Models\Concerns\Trashable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'public_id',
    'name',
    'email',
    'google_id',
    'email_bounced_at',
    'password',
    'role',
    'approval_status',
    'student_number',
    'employee_id',
    'is_active',
    'last_login_at',
    'approved_by',
    'approved_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicUlid, Notifiable, Trashable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_bounced_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'approval_status' => ApprovalStatus::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(self::class, 'approved_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student;
    }

    public function isRegistrar(): bool
    {
        return $this->role === UserRole::Registrar;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function notifications(): MorphMany
    {
        return $this->morphMany(PortalNotification::class, 'notifiable')->latest();
    }

    public function canAccessPortal(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isRegistrar() && $this->approval_status !== ApprovalStatus::Approved) {
            return false;
        }

        return true;
    }
}
