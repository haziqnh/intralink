<?php

declare(strict_types=1);

namespace App\Actions\Appeals;

use App\Enums\AppealStatus;
use App\Enums\AppealType;
use App\Models\Appeal;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DecideAppealAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    public function execute(Appeal $appeal, User $admin, AppealStatus $decision, string $remark): Appeal
    {
        if ($appeal->status !== AppealStatus::Pending) {
            throw new DomainException('This appeal has already been decided.');
        }

        if (! in_array($decision, [AppealStatus::Approved, AppealStatus::Rejected], true)) {
            throw new InvalidArgumentException('Decision must be APPROVED or REJECTED.');
        }

        $trimmed = trim($remark);
        if (mb_strlen($trimmed) < 5) {
            throw new InvalidArgumentException('Review remark is required.');
        }

        return DB::transaction(function () use ($appeal, $admin, $decision, $trimmed): Appeal {
            $autoOverride = false;

            if ($decision === AppealStatus::Approved && $appeal->appeal_type === AppealType::IneligibilityOverride) {
                $appeal->studentProfile->forceFill([
                    'eligibility_override' => true,
                    'eligibility_override_remark' => "Auto-applied via Appeal #{$appeal->id}: {$trimmed}",
                    'eligibility_overridden_by' => $admin->id,
                    'eligibility_overridden_at' => now(),
                ])->save();
                $autoOverride = true;
            }

            $appeal->forceFill([
                'status' => $decision,
                'auto_override_applied' => $autoOverride,
                'reviewed_by' => $admin->id,
                'review_remark' => $trimmed,
                'reviewed_at' => now(),
            ])->save();

            $this->audit->record(
                eventType: $decision === AppealStatus::Approved ? 'appeal.approved' : 'appeal.rejected',
                subjectType: 'Appeal',
                subjectId: $appeal->id,
                before: ['status' => AppealStatus::Pending->value],
                after: [
                    'status' => $decision->value,
                    'auto_override_applied' => $autoOverride,
                ],
                reason: $trimmed,
                actor: $admin,
            );

            return $appeal->refresh();
        });
    }
}
