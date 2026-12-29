<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Company $company): bool
    {
        if (! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web')) {
            return true;
        }

        if ($user->is_external) {
            return $user->companyContacts()
                ->where('company_id', $company->id)
                ->where('is_active', true)
                ->exists();
        }

        if ($user->hasRole(UserRole::Student->value, 'web')) {
            return $company->isVerified() || $company->requested_by_student_id === $user->studentProfile?->id;
        }

        return $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
            && $company->placements()->where('usv_user_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return ! $user->is_external && $user->hasAnyRole([
            UserRole::IntraAdmin->value,
            UserRole::Student->value,
        ], 'web');
    }

    public function update(User $user, Company $company): bool
    {
        if (! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web')) {
            return true;
        }

        return $user->is_external
            && $user->hasRole(UserRole::CompanyHr->value, 'external')
            && $user->companyContacts()->where('company_id', $company->id)->where('is_active', true)->exists();
    }

    public function verify(User $user, Company $company): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web');
    }

    public function delete(User $user, Company $company): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web');
    }
}
