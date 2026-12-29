<?php

declare(strict_types=1);

namespace App\Actions\Evaluations;

use App\Actions\ZeroTrust\VerifyStepUpOtpAction;
use App\Enums\AmendmentStatus;
use App\Enums\EvaluationStatus;
use App\Enums\OtpPurpose;
use App\Enums\PlacementStatus;
use App\Models\Evaluation;
use App\Models\EvaluationItem;
use App\Models\EvaluationRubric;
use App\Models\ExternalSession;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SubmitEvaluationAction
{
    public function __construct(
        private readonly VerifyStepUpOtpAction $stepUp,
        private readonly RecalculateFinalMarkAction $recalculator,
        private readonly HashChainedAuditService $audit,
    ) {}

    /**
     * Submits and immediately locks Evaluation 1 or Evaluation 2.
     * Requires a fresh verified STEP_UP_EVALUATION OTP on the active ExternalSession.
     *
     * @param  array<int, array{score: float|int, comment?: string|null}>  $scoresByRubricId
     */
    public function execute(
        Evaluation $evaluation,
        User $csvUser,
        ExternalSession $session,
        array $scoresByRubricId,
        string $supervisorRemark,
        string $recommendationImprovement,
    ): Evaluation {
        if (! $evaluation->isEditableByCsv()) {
            throw new DomainException("Evaluation is locked ({$evaluation->status->value}) and cannot be modified without an approved Amendment Request.");
        }

        if (! $this->stepUp->hasValidStepUp($session, OtpPurpose::StepUpEvaluation)) {
            throw new DomainException('Fresh STEP_UP_EVALUATION OTP verification is required before submitting this evaluation.');
        }

        if (trim($supervisorRemark) === '' || trim($recommendationImprovement) === '') {
            throw new InvalidArgumentException('Both Company Supervisor Remark and Recommendation for Improvement are required.');
        }

        $rubrics = EvaluationRubric::query()
            ->where('eval_type', $evaluation->eval_type->value)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('semester_id')->orWhere('semester_id', $evaluation->placement->semester_id))
            ->orderBy('sort_order')
            ->get();

        if ($rubrics->isEmpty()) {
            throw new DomainException('No active rubric criteria configured for this evaluation type.');
        }

        $challengeId = $session->otpChallenges()
            ->where('purpose', OtpPurpose::StepUpEvaluation->value)
            ->latest('id')
            ->value('id');

        return DB::transaction(function () use (
            $evaluation,
            $csvUser,
            $session,
            $rubrics,
            $scoresByRubricId,
            $supervisorRemark,
            $recommendationImprovement,
            $challengeId
        ): Evaluation {
            $locked = Evaluation::query()->with(['items', 'placement'])->lockForUpdate()->findOrFail($evaluation->id);
            $wasRevision = $locked->status === EvaluationStatus::UnlockedForRevision;

            $beforeSnapshot = [
                'status' => $locked->status->value,
                'total_score' => $locked->total_score !== null ? (float) $locked->total_score : null,
                'supervisor_remark' => $locked->supervisor_remark,
                'recommendation_improvement' => $locked->recommendation_improvement,
                'items' => $locked->items->map(fn (EvaluationItem $i): array => [
                    'rubric_id' => $i->rubric_id,
                    'score' => (float) $i->score,
                    'weighted_score' => (float) $i->weighted_score,
                ])->all(),
            ];

            $total = 0.0;
            $afterItems = [];

            foreach ($rubrics as $rubric) {
                if (! isset($scoresByRubricId[$rubric->id])) {
                    throw new InvalidArgumentException("Missing score for criterion {$rubric->criterion_code}.");
                }

                $raw = (float) $scoresByRubricId[$rubric->id]['score'];
                $max = (float) $rubric->max_score;
                if ($raw < 0 || $raw > $max) {
                    throw new InvalidArgumentException("Score for {$rubric->criterion_code} must be between 0 and {$max}.");
                }

                $weighted = round(($raw / max(0.01, $max)) * (float) $rubric->weight_percent, 2);
                $total += $weighted;

                EvaluationItem::query()->updateOrCreate(
                    ['evaluation_id' => $locked->id, 'rubric_id' => $rubric->id],
                    [
                        'score' => $raw,
                        'weighted_score' => $weighted,
                        'comment' => $scoresByRubricId[$rubric->id]['comment'] ?? null,
                    ]
                );

                $afterItems[] = [
                    'rubric_id' => $rubric->id,
                    'score' => $raw,
                    'weighted_score' => $weighted,
                ];
            }

            $total = round($total, 2);
            $nextStatus = $wasRevision ? EvaluationStatus::ResubmittedLocked : EvaluationStatus::SubmittedLocked;

            $locked->forceFill([
                'evaluator_user_id' => $csvUser->id,
                'status' => $nextStatus,
                'total_score' => $total,
                'supervisor_remark' => trim($supervisorRemark),
                'recommendation_improvement' => trim($recommendationImprovement),
                'submitted_at' => now(),
                'locked_at' => now(),
                'unlocked_until' => null,
                'revision_count' => $wasRevision ? ($locked->revision_count + 1) : $locked->revision_count,
                'last_step_up_challenge_id' => $challengeId,
            ])->save();

            $afterSnapshot = [
                'status' => $nextStatus->value,
                'total_score' => $total,
                'supervisor_remark' => trim($supervisorRemark),
                'recommendation_improvement' => trim($recommendationImprovement),
                'items' => $afterItems,
            ];

            if ($wasRevision) {
                $locked->amendmentRequests()
                    ->where('status', AmendmentStatus::Approved->value)
                    ->latest('id')
                    ->first()
                    ?->forceFill([
                        'status' => AmendmentStatus::Completed,
                        'snapshot_after' => $afterSnapshot,
                    ])->save();
            }

            $this->stepUp->consumeStepUp($session);

            $this->audit->record(
                eventType: $wasRevision ? 'evaluation.resubmitted_after_amendment' : 'evaluation.submitted',
                subjectType: 'Evaluation',
                subjectId: $locked->id,
                before: $beforeSnapshot,
                after: $afterSnapshot,
                metadata: ['step_up_challenge_id' => $challengeId],
                actor: $csvUser,
            );

            // Auto-recompute USV final mark if already graded
            if ($locked->placement->status === PlacementStatus::Graded) {
                $this->recalculator->execute($locked->placement->refresh(), $csvUser, markGraded: true);
            }

            return $locked->refresh();
        });
    }
}
