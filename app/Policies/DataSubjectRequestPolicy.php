<?php

namespace App\Policies;

use App\Models\DataSubjectRequest;
use App\Models\User;

class DataSubjectRequestPolicy
{
    public function view(User $user, DataSubjectRequest $request): bool
    {
        return (int) $request->user_id === (int) $user->id || $user->isAdmin() || $user->isRegistrar();
    }

    public function update(User $user, DataSubjectRequest $request): bool
    {
        return $user->isAdmin() || $user->isRegistrar();
    }
}
