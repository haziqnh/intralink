<?php

declare(strict_types=1);

namespace App\Actions\Evaluations;

use App\Enums\AmendmentStatus;
use App\Enums\EvaluationStatus;
use App\Models\EvaluationAmendmentRequest;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DecideEvaluationAmendmentAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    public function execute(
        EvaluationAmendmentRequest $request,
        User $admin,
        AmendmentStatus $decision,
        string $remark,
    ): EvaluationAmendmentRequest {
        if ($request->status !== AmendmentStatus::Pending) {
            throw new DomainException('This amendment request has already been decided.');
        }

        if (! in_array($decision, [AmendmentStatus::Approved, AmendmentStatus::Rejected], true)) {
            throw new InvalidArgumentException('Decision must be APPROVED or REJECTED.');
        }

        $trimmed = trim($remark);
        if (mb_strlen($trimmed) < 5) {
            throw new InvalidArgumentException('Review remark is mandatory.');
        }

        return DB::transaction(function () use ($request, $admin, $decision, $trimmed): EvaluationAmendmentRequest {
            $eval = $request->evaluation;

            if ($decision === AmendmentStatus::Approved) {
                $hours = max(1, (int) $request->unlock_window_hours);
                $expiresAt = now()->addHours($hours);

                $request->forceFill([
                    'status' => AmendmentStatus::Approved,
                    'reviewed_by_user_id' => $admin->id,
                    'review_remark' => $trimmed,
                    'reviewed_at' => now(),
                    'unlock_expires_at' => $expiresAt,
                ])->save();

                $eval->forceFill([
                    'status' => EvaluationStatus::UnlockedForRevision,
                    'unlocked_until' => $expiresAt,
                ])->save();

                $this->audit->record(
                    eventType: 'evaluation.amendment_approved',
                    subjectType: 'EvaluationAmendmentRequest',
                    subjectId: $request->id,
                    after: ['status' => 'UNLOCKED_FOR_REVISION', 'unlock_expires_at' => $expiresAt->utc()->toIso8601String()],
                    reason: $trimmed,
                    actor: $admin,
                );
            } else {
                $priorLocked = $eval->revision_count > 0
                    ? EvaluationStatus::ResubmittedLocked
                    : EvaluationStatus::SubmittedLocked;

                $request->forceFill([
                    'status' => AmendmentStatus::Rejected,
                    'reviewed_by_user_id' => $admin->id,
                    'review_remark' => $trimmed,
                    'reviewed_at' => now(),
                ])->save();

                $eval->forceFill(['status' => $priorLocked])->save();

                $this->audit->record(
                    eventType: 'evaluation.amendment_rejected',
                    subjectType: 'EvaluationAmendmentRequest',
                    subjectId: $request->id,
                    after: ['status' => $priorLocked->value],
                    reason: $trimmed,
                    actor: $admin,
                );
            }

            return $request->refresh();
        });
    }
}
