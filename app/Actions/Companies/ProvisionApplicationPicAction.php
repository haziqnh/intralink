<?php

declare(strict_types=1);

namespace App\Actions\Companies;

use App\Enums\ContactCategory;
use App\Enums\MfaDriver;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\MfaDevice;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProvisionApplicationPicAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    /**
     * Auto-provisions a passwordless external PIC account for a VERIFIED company
     * when a student enters a new PIC during internship application.
     * Flags requires_intra_review = true for Unit INTRA oversight/revocation.
     *
     * @param  array{name: string, email: string, job_title: string, phone: string, pic_role: string}  $picData
     */
    public function execute(Company $company, User $studentUser, array $picData): CompanyContact
    {
        if (! $company->isVerified()) {
            throw new DomainException('Company must be VERIFIED before adding an application PIC.');
        }

        $email = strtolower(trim($picData['email']));
        $picRole = strtoupper(trim($picData['pic_role']));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Please provide a valid corporate email address for the PIC.');
        }

        if (! in_array($picRole, ['CHR', 'CSV', 'BOTH'], true)) {
            throw new InvalidArgumentException('PIC role must be CHR, CSV, or BOTH.');
        }

        $this->assertAllowedExternalEmail($email);

        $rolesToGrant = match ($picRole) {
            'CHR' => [UserRole::CompanyHr],
            'CSV' => [UserRole::CompanySupervisor],
            'BOTH' => [UserRole::CompanyHr, UserRole::CompanySupervisor],
        };

        return DB::transaction(function () use ($company, $studentUser, $picData, $email, $picRole, $rolesToGrant): CompanyContact {
            $existing = CompanyContact::withTrashed()
                ->where('company_id', $company->id)
                ->where('email', $email)
                ->first();

            if ($existing) {
                if ($existing->trashed()) {
                    throw new DomainException('This contact email has been deactivated for this company. Please select another PIC.');
                }

                if ($existing->verification_status === VerificationStatus::Rejected) {
                    throw new DomainException('This contact person was previously rejected by Unit INTRA and cannot be used.');
                }

                if ($existing->verification_status === VerificationStatus::Pending || ! $existing->is_active) {
                    throw new DomainException('This contact person is currently pending verification or inactive.');
                }

                $user = $this->ensureExternalUser($email, $existing->name, $rolesToGrant);
                $mergedPicRole = $this->mergePicRole($existing->pic_role, $picRole);

                $existing->forceFill([
                    'user_id' => $existing->user_id ?? $user->id,
                    'pic_role' => $mergedPicRole,
                ])->save();

                return $existing->refresh();
            }

            $user = $this->ensureExternalUser($email, trim($picData['name']), $rolesToGrant);

            $category = $picRole === 'CSV' ? ContactCategory::Training : ContactCategory::Hr;

            $contact = CompanyContact::query()->create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'category' => $category,
                'pic_role' => $picRole,
                'name' => trim($picData['name']),
                'job_title' => trim($picData['job_title']),
                'phone' => trim($picData['phone']),
                'email' => $email,
                'is_active' => true,
                'verification_status' => VerificationStatus::Verified,
                'source' => 'STUDENT_APPLICATION',
                'requires_intra_review' => true,
                'requested_by_user_id' => $studentUser->id,
                'verification_remark' => 'Auto-provisioned via student application; flagged for Unit INTRA review.',
            ]);

            $this->audit->record(
                eventType: 'company_contact.auto_provisioned_by_application',
                subjectType: 'CompanyContact',
                subjectId: $contact->id,
                after: [
                    'company_id' => $company->id,
                    'email' => $email,
                    'pic_role' => $picRole,
                    'source' => 'STUDENT_APPLICATION',
                    'requires_intra_review' => true,
                ],
                actor: $studentUser,
            );

            return $contact->refresh();
        });
    }

    private function assertAllowedExternalEmail(string $email): void
    {
        $domain = substr(strrchr($email, '@') ?: '', 1);
        $blockedDomains = array_map(
            'strtolower',
            (array) config('intralink.security.blocked_external_email_domains', ['utn.test', 'student.utn.test'])
        );

        if ($domain === '' || in_array($domain, $blockedDomains, true)) {
            throw new DomainException('University/student email addresses cannot be used as a company PIC. Please enter a corporate email address.');
        }

        $internalExists = User::query()
            ->where('email', $email)
            ->where('is_external', false)
            ->exists();

        if ($internalExists) {
            throw new DomainException('This email address belongs to an internal university account and cannot be used as a company PIC.');
        }
    }

    /**
     * @param  list<UserRole>  $rolesToGrant
     */
    private function ensureExternalUser(string $email, string $name, array $rolesToGrant): User
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => null,
                'is_external' => true,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        if (! $user->is_external) {
            throw new DomainException('Contact email belongs to an internal university account.');
        }

        foreach ($rolesToGrant as $role) {
            if (! $user->hasRole($role->value, 'external')) {
                $user->assignRole($role->value);
            }
        }

        MfaDevice::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'driver' => MfaDriver::EmailOtp->value,
            ],
            [
                'label' => 'Verified Corporate Email',
                'is_primary' => true,
                'confirmed_at' => now(),
            ]
        );

        return $user;
    }

    private function mergePicRole(?string $current, string $requested): string
    {
        $current = strtoupper((string) ($current ?: 'CHR'));
        if ($current === 'BOTH' || $requested === 'BOTH' || $current !== $requested) {
            return 'BOTH';
        }

        return $current;
    }
}
