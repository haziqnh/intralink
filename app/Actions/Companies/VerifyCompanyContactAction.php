<?php

declare(strict_types=1);

namespace App\Actions\Companies;

use App\Enums\ContactCategory;
use App\Enums\MfaDriver;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\CompanyContact;
use App\Models\MfaDevice;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class VerifyCompanyContactAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}
    public function execute(
        CompanyContact $contact,
        User $admin,
        VerificationStatus $decision,
        ?string $remark = null,
        ?UserRole $externalRole = null
    ): CompanyContact {
        if (! in_array($decision, [VerificationStatus::Verified, VerificationStatus::Rejected], true)) {
            throw new InvalidArgumentException('Decision must be VERIFIED or REJECTED.');
        }

        if ($decision === VerificationStatus::Rejected && blank($remark)) {
            throw new InvalidArgumentException('A rejection remark is mandatory.');
        }

        return DB::transaction(function () use ($contact, $admin, $decision, $remark, $externalRole): CompanyContact {
            if ($decision === VerificationStatus::Rejected) {
                $contact->forceFill([
                    'verification_status' => VerificationStatus::Rejected,
                    'is_active' => false,
                    'verification_remark' => trim((string) $remark),
                    'verified_by' => $admin->id,
                    'verified_at' => now(),
                ])->save();

                return $contact->refresh();
            }

            if (! $contact->company->isVerified()) {
                throw new InvalidArgumentException('Parent company must be VERIFIED before activating a contact person.');
            }

            $role = $externalRole ?? ($contact->category === ContactCategory::Hr
                ? UserRole::CompanyHr
                : UserRole::CompanySupervisor);

            // Provision passwordless external user (CHECK constraint guarantees password IS NULL)
            $user = User::query()->firstOrCreate(
                ['email' => strtolower(trim($contact->email))],
                [
                    'name' => $contact->name,
                    'password' => null,
                    'is_external' => true,
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                ]
            );

            if (! $user->is_external) {
                throw new InvalidArgumentException('Contact email belongs to an internal university account.');
            }

            if (! $user->hasRole($role->value, 'external')) {
                $user->assignRole($role->value);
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

            $contact->forceFill([
                'user_id' => $user->id,
                'verification_status' => VerificationStatus::Verified,
                'is_active' => true,
                'verification_remark' => $remark ? trim($remark) : null,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ])->save();

            $this->audit->record(
                eventType: 'company_contact.verified',
                subjectType: 'CompanyContact',
                subjectId: $contact->id,
                before: ['verification_status' => 'PENDING', 'is_active' => false],
                after: ['verification_status' => 'VERIFIED', 'is_active' => true, 'role' => $role->value],
                reason: $remark ? trim($remark) : null,
                actor: $admin,
            );

            return $contact->refresh();
        });
    }
}
