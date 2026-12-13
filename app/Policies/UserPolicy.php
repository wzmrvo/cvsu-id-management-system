<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPortal() && $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->canAccessPortal() && $user->isAdmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->canAccessPortal() && $user->isAdmin();
    }

    public function approveStaff(User $user, User $target): bool
    {
        return $user->canAccessPortal() && $user->isAdmin() && $target->isRegistrar();
    }

    public function deactivateStudent(User $user, User $target): bool
    {
        return $user->canAccessPortal() && $user->isAdmin() && $target->isStudent();
    }
}
