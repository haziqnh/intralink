<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Appeal;
use App\Models\User;

class AppealPolicy
{
    public function view(User $user, Appeal $appeal): bool
    {
        if ($user->is_external) {
            return false;
        }

        if ($user->hasRole(UserRole::IntraAdmin->value, 'web')) {
            return true;
        }

        if ($user->hasRole(UserRole::Student->value, 'web')) {
            return $appeal->student_profile_id === $user->studentProfile?->id;
        }

        return $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
            && $appeal->placement?->usv_user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::Student->value, 'web');
    }

    public function decide(User $user, Appeal $appeal): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web');
    }
}
