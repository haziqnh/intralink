<?php

declare(strict_types=1);

namespace App\Actions\Companies;

use App\Enums\VerificationStatus;
use App\Models\Company;
use App\Models\User;
use InvalidArgumentException;

class VerifyCompanyAction
{
    public function execute(Company $company, User $admin, VerificationStatus $decision, ?string $remark = null): Company
    {
        if (! in_array($decision, [VerificationStatus::Verified, VerificationStatus::Rejected], true)) {
            throw new InvalidArgumentException('Decision must be VERIFIED or REJECTED.');
        }

        if ($decision === VerificationStatus::Rejected && blank($remark)) {
            throw new InvalidArgumentException('A rejection remark is mandatory.');
        }

        $company->forceFill([
            'verification_status' => $decision,
            'verification_remark' => $remark ? trim($remark) : null,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ])->save();

        return $company->refresh();
    }
}
