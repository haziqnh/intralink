<?php

declare(strict_types=1);

namespace App\Actions\Evaluations;

use App\Actions\ZeroTrust\VerifyStepUpOtpAction;
use App\Enums\AmendmentStatus;
use App\Enums\EvaluationStatus;
use App\Enums\OtpPurpose;
use App\Models\Evaluation;
use App\Models\EvaluationAmendmentRequest;
use App\Models\ExternalSession;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RequestEvaluationAmendmentAction
{
    public function __construct(
        private readonly VerifyStepUpOtpAction $stepUp,
        private readonly HashChainedAuditService $audit,
    ) {}

    public function execute(
        Evaluation $evaluation,
        User $csvUser,
        ExternalSession $session,
        string $reason,
    ): EvaluationAmendmentRequest {
        if (! $evaluation->status->isLocked()) {
            throw new DomainException('Only a locked evaluation may have an Amendment Request filed.');
        }

        if ($evaluation->amendmentRequests()->where('status', AmendmentStatus::Pending->value)->exists()) {
            throw new DomainException('An amendment request is already pending for this evaluation.');
        }

        $trimmed = trim($reason);
        if (mb_strlen($trimmed) < 20) {
            throw new InvalidArgumentException('Justification reason must be at least 20 characters.');
        }

        if (! $this->stepUp->hasValidStepUp($session, OtpPurpose::StepUpAmendment)) {
            throw new DomainException('Fresh STEP_UP_AMENDMENT OTP verification is required to file an amendment request.');
        }

        $challengeId = $session->otpChallenges()
            ->where('purpose', OtpPurpose::StepUpAmendment->value)
            ->latest('id')
            ->value('id');

        if (! $challengeId) {
            throw new DomainException('Step-up OTP challenge proof record not found.');
        }

        return DB::transaction(function () use ($evaluation, $csvUser, $session, $trimmed, $challengeId): EvaluationAmendmentRequest {
            $evaluation->loadMissing('items');

            $snapshotBefore = [
                'status' => $evaluation->status->value,
                'total_score' => $evaluation->total_score !== null ? (float) $evaluation->total_score : null,
                'supervisor_remark' => $evaluation->supervisor_remark,
                'recommendation_improvement' => $evaluation->recommendation_improvement,
                'items' => $evaluation->items->map(fn ($i): array => [
                    'rubric_id' => $i->rubric_id,
                    'score' => (float) $i->score,
                    'weighted_score' => (float) $i->weighted_score,
                ])->all(),
            ];

            $req = EvaluationAmendmentRequest::query()->create([
                'evaluation_id' => $evaluation->id,
                'requested_by_user_id' => $csvUser->id,
                'justification_reason' => $trimmed,
                'status' => AmendmentStatus::Pending,
                'unlock_window_hours' => (int) config('intralink.security.unlock_window_hours', 24),
                'snapshot_before' => $snapshotBefore,
                'step_up_challenge_id' => $challengeId,
            ]);

            $evaluation->forceFill(['status' => EvaluationStatus::AmendmentRequested])->save();
            $this->stepUp->consumeStepUp($session);

            $this->audit->record(
                eventType: 'evaluation.amendment_requested',
                subjectType: 'EvaluationAmendmentRequest',
                subjectId: $req->id,
                before: $snapshotBefore,
                after: ['status' => EvaluationStatus::AmendmentRequested->value],
                reason: $trimmed,
                metadata: ['step_up_challenge_id' => $challengeId],
                actor: $csvUser,
            );

            return $req;
        });
    }
}
