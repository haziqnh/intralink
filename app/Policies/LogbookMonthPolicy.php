<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\LogbookMonthStatus;
use App\Enums\UserRole;
use App\Models\LogbookMonth;
use App\Models\User;

class LogbookMonthPolicy
{
    public function view(User $user, LogbookMonth $month): bool
    {
        if (! $user->is_external) {
            if ($user->hasRole(UserRole::IntraAdmin->value, 'web')) {
                return true;
            }

            if ($user->hasRole(UserRole::Student->value, 'web')) {
                return $month->placement->student_profile_id === $user->studentProfile?->id;
            }

            return $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
                && $month->placement->usv_user_id === $user->id;
        }

        return $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $month->placement->csvContact?->user_id === $user->id;
    }

    public function submit(User $user, LogbookMonth $month): bool
    {
        return ! $user->is_external
            && $user->hasRole(UserRole::Student->value, 'web')
            && $month->placement->student_profile_id === $user->studentProfile?->id
            && in_array($month->status, [LogbookMonthStatus::Draft, LogbookMonthStatus::ReadyToSubmit], true);
    }

    public function acknowledge(User $user, LogbookMonth $month): bool
    {
        return $user->is_external
            && $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $month->placement->csvContact?->user_id === $user->id
            && $month->status === LogbookMonthStatus::PendingReview;
    }

    public function reviewAsUsv(User $user, LogbookMonth $month): bool
    {
        return ! $user->is_external
            && $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
            && $month->placement->usv_user_id === $user->id;
    }
}
