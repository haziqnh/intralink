<?php

declare(strict_types=1);

namespace App\Actions\Companies;

use App\Enums\VerificationStatus;
use App\Models\Company;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use InvalidArgumentException;

class VerifyCompanyAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    public function execute(Company $company, User $admin, VerificationStatus $decision, ?string $remark = null): Company
    {
        if (! in_array($decision, [VerificationStatus::Verified, VerificationStatus::Rejected], true)) {
            throw new InvalidArgumentException('Decision must be VERIFIED or REJECTED.');
        }

        if ($decision === VerificationStatus::Rejected && blank($remark)) {
            throw new InvalidArgumentException('A rejection remark is mandatory.');
        }

        $before = ['verification_status' => $company->verification_status->value];

        $company->forceFill([
            'verification_status' => $decision,
            'verification_remark' => $remark ? trim($remark) : null,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ])->save();

        $this->audit->record(
            eventType: $decision === VerificationStatus::Verified ? 'company.approved' : 'company.rejected',
            subjectType: 'Company',
            subjectId: $company->id,
            before: $before,
            after: ['verification_status' => $decision->value],
            reason: $remark ? trim($remark) : null,
            actor: $admin,
        );

        return $company->refresh();
    }
}
