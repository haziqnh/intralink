<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Placement;
use App\Models\User;

class PlacementPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Placement $placement): bool
    {
        if (! $user->is_external) {
            if ($user->hasRole(UserRole::IntraAdmin->value, 'web')) {
                return true;
            }

            if ($user->hasRole(UserRole::UniversitySupervisor->value, 'web')) {
                return $placement->usv_user_id === $user->id;
            }

            return $user->hasRole(UserRole::Student->value, 'web')
                && $placement->student_profile_id === $user->studentProfile?->id;
        }

        if ($user->hasRole(UserRole::CompanyHr->value, 'external')) {
            return $user->companyContacts()->where('company_id', $placement->company_id)->where('is_active', true)->exists();
        }

        return $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $placement->csvContact?->user_id === $user->id;
    }

    public function confirm(User $user): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web');
    }

    public function assignUsv(User $user, Placement $placement): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web');
    }

    public function grade(User $user, Placement $placement): bool
    {
        return ! $user->is_external
            && $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
            && $placement->usv_user_id === $user->id;
    }

    public function submitStudentReportDuty(User $user, Placement $placement): bool
    {
        return ! $user->is_external
            && $user->hasRole(UserRole::Student->value, 'web')
            && $placement->student_profile_id === $user->studentProfile?->id;
    }

    public function submitChrReportDuty(User $user, Placement $placement): bool
    {
        return $user->is_external
            && $user->hasRole(UserRole::CompanyHr->value, 'external')
            && $user->companyContacts()->where('company_id', $placement->company_id)->where('is_active', true)->exists();
    }
}
