<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\EvaluationAmendmentRequest;
use App\Models\User;

class EvaluationAmendmentPolicy
{
    public function view(User $user, EvaluationAmendmentRequest $request): bool
    {
        if (! $user->is_external) {
            if ($user->hasRole(UserRole::IntraAdmin->value, 'web')) {
                return true;
            }

            return $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
                && $request->evaluation->placement->usv_user_id === $user->id;
        }

        return $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $request->requested_by_user_id === $user->id;
    }

    public function decide(User $user, EvaluationAmendmentRequest $request): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web');
    }
}
