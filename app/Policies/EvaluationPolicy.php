<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\User;

class EvaluationPolicy
{
    public function view(User $user, Evaluation $evaluation): bool
    {
        if (! $user->is_external) {
            if ($user->hasRole(UserRole::IntraAdmin->value, 'web')) {
                return true;
            }

            if ($user->hasRole(UserRole::UniversitySupervisor->value, 'web')) {
                return $evaluation->placement->usv_user_id === $user->id;
            }

            // Student can view existence/status of their own evaluation
            return $user->hasRole(UserRole::Student->value, 'web')
                && $evaluation->placement->student_profile_id === $user->studentProfile?->id;
        }

        return $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $evaluation->placement->csvContact?->user_id === $user->id;
    }

    /**
     * Confirmed Decision #3: Hide BOTH raw CSV scores and qualitative remarks
     * from Students strictly until placements.status = GRADED.
     */
    public function viewScoresAndRemarks(User $user, Evaluation $evaluation): bool
    {
        if (! $this->view($user, $evaluation)) {
            return false;
        }

        if (! $user->is_external && $user->hasRole(UserRole::Student->value, 'web')) {
            return $evaluation->placement->isGraded();
        }

        return true;
    }

    public function update(User $user, Evaluation $evaluation): bool
    {
        return $user->is_external
            && $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $evaluation->placement->csvContact?->user_id === $user->id
            && $evaluation->isEditableByCsv();
    }

    public function requestAmendment(User $user, Evaluation $evaluation): bool
    {
        return $user->is_external
            && $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $evaluation->placement->csvContact?->user_id === $user->id
            && $evaluation->status->isLocked();
    }

    public function reviewAsUsv(User $user, Evaluation $evaluation): bool
    {
        return ! $user->is_external
            && $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
            && $evaluation->placement->usv_user_id === $user->id;
    }
}
