<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\BriefingSession;
use App\Models\User;

class BriefingSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->is_external && $user->hasAnyRole([
            UserRole::IntraAdmin->value,
            UserRole::UniversitySupervisor->value,
            UserRole::Student->value,
        ], 'web');
    }

    public function view(User $user, BriefingSession $session): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web');
    }

    public function update(User $user, BriefingSession $session): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, BriefingSession $session): bool
    {
        return $this->create($user);
    }

    public function attend(User $user, BriefingSession $session): bool
    {
        return ! $user->is_external
            && $user->hasRole(UserRole::Student->value, 'web')
            && $session->is_active;
    }
}
