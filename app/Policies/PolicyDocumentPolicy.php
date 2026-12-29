<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PolicyDocument;
use App\Models\User;

class PolicyDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->is_external && $user->hasAnyRole([
            UserRole::IntraAdmin->value,
            UserRole::UniversitySupervisor->value,
            UserRole::Student->value,
        ], 'web');
    }

    public function create(User $user): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web');
    }

    public function update(User $user, PolicyDocument $doc): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, PolicyDocument $doc): bool
    {
        return $this->create($user);
    }
}
