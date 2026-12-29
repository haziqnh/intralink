<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CompanyContact;
use App\Models\User;

class CompanyContactPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CompanyContact $contact): bool
    {
        if (! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web')) {
            return true;
        }

        if ($user->is_external) {
            return $user->companyContacts()
                ->where('company_id', $contact->company_id)
                ->where('is_active', true)
                ->exists();
        }

        if ($user->hasRole(UserRole::Student->value, 'web')) {
            return $contact->isVerifiedAndActive() || $contact->requested_by_user_id === $user->id;
        }

        return $user->hasRole(UserRole::UniversitySupervisor->value, 'web');
    }

    public function create(User $user): bool
    {
        if (! $user->is_external) {
            return $user->hasAnyRole([UserRole::IntraAdmin->value, UserRole::Student->value], 'web');
        }

        return $user->hasRole(UserRole::CompanyHr->value, 'external');
    }

    public function update(User $user, CompanyContact $contact): bool
    {
        if (! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web')) {
            return true;
        }

        return $user->is_external
            && $user->hasRole(UserRole::CompanyHr->value, 'external')
            && $user->companyContacts()->where('company_id', $contact->company_id)->where('is_active', true)->exists();
    }

    public function verify(User $user, CompanyContact $contact): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web');
    }

    public function delete(User $user, CompanyContact $contact): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web');
    }
}
