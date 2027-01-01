<?php

declare(strict_types=1);

namespace App\Actions\Companies;

use App\Actions\Placements\ActivateIntraPlacementAction;
use App\Enums\ContactCategory;
use App\Enums\MfaDriver;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\CompanyContact;
use App\Models\MfaDevice;
use App\Models\Placement;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class VerifyCompanyContactAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit,
        private readonly ActivateIntraPlacementAction $activator,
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

        $verified = DB::transaction(function () use ($contact, $admin, $decision, $remark, $externalRole): CompanyContact {
            if ($decision === VerificationStatus::Rejected) {
                $contact->forceFill([
                    'verification_status' => VerificationStatus::Rejected,
                    'is_active' => false,
                    'requires_intra_review' => false,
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
                'requires_intra_review' => false,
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

        // FR-RD-003: Automatically activate any dual-submitted REPORT_DUTY_PARTIAL placements waiting on this [CSV].
        if ($decision === VerificationStatus::Verified) {
            $waitingPlacements = Placement::query()
                ->where('status', PlacementStatus::ReportDutyPartial->value)
                ->whereHas('reportDuty', fn ($q) => $q->where('chr_assigned_csv_contact_id', $verified->id))
                ->get();

            foreach ($waitingPlacements as $waitingPlacement) {
                $this->activator->tryActivate($waitingPlacement, $admin);
            }
        }

        return $verified;
    }
}
