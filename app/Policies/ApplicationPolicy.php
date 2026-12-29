<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Application $application): bool
    {
        if (! $user->is_external) {
            if ($user->hasRole(UserRole::IntraAdmin->value, 'web')) {
                return true;
            }

            if ($user->hasRole(UserRole::Student->value, 'web')) {
                return $application->student_profile_id === $user->studentProfile?->id;
            }

            return $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
                && $application->placement?->usv_user_id === $user->id;
        }

        if ($user->hasRole(UserRole::CompanyHr->value, 'external')
            && $user->companyContacts()
                ->where('company_id', $application->company_id)
                ->where('is_active', true)
                ->where('verification_status', VerificationStatus::Verified->value)
                ->exists()) {
            return true;
        }

        return $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $user->companyContacts()
                ->where('id', $application->contact_id)
                ->where('company_id', $application->company_id)
                ->where('is_active', true)
                ->where('verification_status', VerificationStatus::Verified->value)
                ->exists();
    }

    public function create(User $user): bool
    {
        return ! $user->is_external && $user->hasRole(UserRole::Student->value, 'web');
    }

    public function respondAsHr(User $user, Application $application): bool
    {
        return $this->respondAsPic($user, $application);
    }

    public function respondAsPic(User $user, Application $application): bool
    {
        if (! $user->is_external || $application->status !== ApplicationStatus::Submitted) {
            return false;
        }

        if ($user->hasRole(UserRole::CompanyHr->value, 'external')
            && $user->companyContacts()
                ->where('company_id', $application->company_id)
                ->where('is_active', true)
                ->where('verification_status', VerificationStatus::Verified->value)
                ->exists()) {
            return true;
        }

        return $user->hasRole(UserRole::CompanySupervisor->value, 'external')
            && $user->companyContacts()
                ->where('id', $application->contact_id)
                ->where('company_id', $application->company_id)
                ->where('is_active', true)
                ->where('verification_status', VerificationStatus::Verified->value)
                ->exists();
    }

    public function respondAsStudent(User $user, Application $application): bool
    {
        return ! $user->is_external
            && $user->hasRole(UserRole::Student->value, 'web')
            && $application->student_profile_id === $user->studentProfile?->id;
    }

    public function downloadCoverLetter(User $user, Application $application): bool
    {
        return $this->view($user, $application);
    }
}
