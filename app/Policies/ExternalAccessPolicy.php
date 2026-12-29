<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ExternalAccessToken;
use App\Models\User;

class ExternalAccessPolicy
{
    public function viewAny(User $user): bool
    {
        return (! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web'))
            || ($user->is_external && $user->hasRole(UserRole::CompanyHr->value, 'external'));
    }

    public function issueForCompany(User $user, int $companyId, string $targetRoleScope): bool
    {
        if (! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web')) {
            return true;
        }

        return $user->is_external
            && $user->hasRole(UserRole::CompanyHr->value, 'external')
            && $targetRoleScope === UserRole::CompanySupervisor->value
            && $user->companyContacts()->where('company_id', $companyId)->where('is_active', true)->exists();
    }

    public function revoke(User $user, ExternalAccessToken $token): bool
    {
        if (! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web')) {
            return true;
        }

        // [CHR] may revoke strictly same-company [CSV] tokens only.
        return $user->is_external
            && $user->hasRole(UserRole::CompanyHr->value, 'external')
            && $token->role_scope === UserRole::CompanySupervisor->value
            && $user->companyContacts()->where('company_id', $token->company_id)->where('is_active', true)->exists();
    }
}
