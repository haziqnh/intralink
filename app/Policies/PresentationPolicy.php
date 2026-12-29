<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Presentation;
use App\Models\User;

class PresentationPolicy
{
    public function view(User $user, Presentation $presentation): bool
    {
        if (! $user->is_external) {
            if ($user->hasRole(UserRole::IntraAdmin->value, 'web')) {
                return true;
            }

            if ($user->hasRole(UserRole::UniversitySupervisor->value, 'web')) {
                return $presentation->usv_user_id === $user->id;
            }

            return $user->hasRole(UserRole::Student->value, 'web')
                && $presentation->placement->student_profile_id === $user->studentProfile?->id;
        }

        return $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $presentation->placement->csvContact?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::UniversitySupervisor->value, 'web');
    }

    public function update(User $user, Presentation $presentation): bool
    {
        return ! $user->is_external
            && $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
            && $presentation->usv_user_id === $user->id;
    }
}
