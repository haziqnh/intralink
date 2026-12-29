<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\LogbookEntry;
use App\Models\User;

class LogbookEntryPolicy
{
    public function view(User $user, LogbookEntry $entry): bool
    {
        if (! $user->is_external) {
            if ($user->hasRole(UserRole::IntraAdmin->value, 'web')) {
                return true;
            }

            if ($user->hasRole(UserRole::Student->value, 'web')) {
                return $entry->placement->student_profile_id === $user->studentProfile?->id;
            }

            return $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
                && $entry->placement->usv_user_id === $user->id;
        }

        return $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $entry->placement->csvContact?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::Student->value, 'web');
    }

    public function update(User $user, LogbookEntry $entry): bool
    {
        return ! $user->is_external
            && $user->hasRole(UserRole::Student->value, 'web')
            && $entry->placement->student_profile_id === $user->studentProfile?->id
            && ! $entry->is_locked
            && ! $entry->month->isLocked();
    }

    public function delete(User $user, LogbookEntry $entry): bool
    {
        return $this->update($user, $entry);
    }
}
