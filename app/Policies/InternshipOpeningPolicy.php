<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\InternshipOpening;
use App\Models\User;

class InternshipOpeningPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, InternshipOpening $opening): bool
    {
        if (! $user->is_external) {
            return true;
        }

        return $user->companyContacts()
            ->where('company_id', $opening->company_id)
            ->where('is_active', true)
            ->exists();
    }

    public function create(User $user): bool
    {
        return (! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web'))
            || ($user->is_external && $user->hasRole(UserRole::CompanyHr->value, 'external'));
    }

    public function update(User $user, InternshipOpening $opening): bool
    {
        if (! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web')) {
            return true;
        }

        return $user->is_external
            && $user->hasRole(UserRole::CompanyHr->value, 'external')
            && $user->companyContacts()->where('company_id', $opening->company_id)->where('is_active', true)->exists();
    }

    public function delete(User $user, InternshipOpening $opening): bool
    {
        return $this->update($user, $opening);
    }
}
