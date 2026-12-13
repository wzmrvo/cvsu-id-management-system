<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPortal() && ($user->isRegistrar() || $user->isAdmin());
    }

    public function view(User $user, Application $application): bool
    {
        if (! $user->canAccessPortal()) {
            return false;
        }

        if ($user->isRegistrar() || $user->isAdmin()) {
            return true;
        }

        return $application->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->canAccessPortal() && $user->isStudent();
    }

    public function update(User $user, Application $application): bool
    {
        if (! $user->canAccessPortal()) {
            return false;
        }

        if ($user->isRegistrar()) {
            return true;
        }

        return $user->isStudent() && $application->user_id === $user->id;
    }

    public function review(User $user): bool
    {
        return $user->canAccessPortal() && $user->isRegistrar();
    }
}
