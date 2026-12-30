<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AmendmentStatus;
use App\Enums\EvaluationStatus;
use App\Models\Evaluation;
use App\Services\Audit\HashChainedAuditService;
use Illuminate\Console\Command;

class RelockExpiredEvaluationsCommand extends Command
{
    protected $signature = 'intralink:relock-expired-evaluations';

    protected $description = 'Automatically re-locks evaluations whose 24-hour amendment unlock window has elapsed.';

    public function handle(HashChainedAuditService $audit): int
    {
        $expired = Evaluation::query()
            ->where('status', EvaluationStatus::UnlockedForRevision->value)
            ->whereNotNull('unlocked_until')
            ->where('unlocked_until', '<', now())
            ->get();

        foreach ($expired as $eval) {
            $relockedStatus = $eval->revision_count > 0
                ? EvaluationStatus::ResubmittedLocked
                : EvaluationStatus::SubmittedLocked;

            $eval->forceFill([
                'status' => $relockedStatus,
                'unlocked_until' => null,
            ])->save();

            $eval->amendmentRequests()
                ->where('status', AmendmentStatus::Approved->value)
                ->update(['status' => AmendmentStatus::Expired]);

            $audit->record(
                eventType: 'evaluation.unlock_expired_relocked',
                subjectType: 'Evaluation',
                subjectId: $eval->id,
                before: ['status' => EvaluationStatus::UnlockedForRevision->value],
                after: ['status' => $relockedStatus->value],
                reason: '24-hour amendment unlock window expired.',
            );
        }

        $this->info("Re-locked {$expired->count()} expired evaluation(s).");

        return self::SUCCESS;
    }
}
