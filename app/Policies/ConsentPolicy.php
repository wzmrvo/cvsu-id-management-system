<?php

namespace App\Policies;

use App\Models\Consent;
use App\Models\User;

class ConsentPolicy
{
    public function view(User $user, Consent $consent): bool
    {
        return (int) $consent->user_id === (int) $user->id || $user->isAdmin();
    }
}
