<?php

declare(strict_types=1);

namespace App\Actions\Evaluations;

use App\Enums\EvaluationType;
use App\Enums\PlacementStatus;
use App\Models\Placement;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;

class RecalculateFinalMarkAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    public function execute(Placement $placement, ?User $actor = null, bool $markGraded = true): Placement
    {
        $weights = SystemSetting::getValue('grading.final_weights', config('intralink.defaults.grading_final_weights'));
        $eval1 = $placement->evaluations()->where('eval_type', EvaluationType::Eval1->value)->first();
        $eval2 = $placement->evaluations()->where('eval_type', EvaluationType::Eval2->value)->first();

        $e1 = (float) ($eval1?->total_score ?? 0);
        $e2 = (float) ($eval2?->total_score ?? 0);
        $rep = (float) ($placement->usv_report_mark ?? 0);
        $log = (float) ($placement->usv_logbook_mark ?? 0);
        $pres = (float) ($placement->usv_presentation_mark ?? 0);

        if ($markGraded && ($placement->usv_report_mark === null || $placement->usv_logbook_mark === null || $placement->usv_presentation_mark === null)) {
            throw new DomainException('USV must enter Report, Logbook, and Presentation marks before finalizing grading.');
        }

        $finalMark = round((
            ((float) $weights['csv_eval1'] * $e1)
            + ((float) $weights['csv_eval2'] * $e2)
            + ((float) $weights['usv_report'] * $rep)
            + ((float) $weights['usv_logbook'] * $log)
            + ((float) $weights['usv_presentation'] * $pres)
        ) / 100.0, 2);

        $grade = self::markToGrade($finalMark);
        $before = [
            'status' => $placement->status->value,
            'final_mark' => $placement->final_mark !== null ? (float) $placement->final_mark : null,
            'final_grade' => $placement->final_grade,
        ];

        $nextStatus = $markGraded ? PlacementStatus::Graded : $placement->status;

        $placement->forceFill([
            'final_mark' => $finalMark,
            'final_grade' => $grade,
            'status' => $nextStatus,
            'graded_at' => $markGraded ? ($placement->graded_at ?? now()) : $placement->graded_at,
        ])->save();

        $this->audit->record(
            eventType: 'placement.final_graded',
            subjectType: 'Placement',
            subjectId: $placement->id,
            before: $before,
            after: [
                'status' => $nextStatus->value,
                'final_mark' => $finalMark,
                'final_grade' => $grade,
                'weights' => $weights,
            ],
            actor: $actor,
        );

        return $placement->refresh();
    }

    public static function markToGrade(float $mark): string
    {
        return match (true) {
            $mark >= 80.0 => 'A',
            $mark >= 75.0 => 'A-',
            $mark >= 70.0 => 'B+',
            $mark >= 65.0 => 'B',
            $mark >= 60.0 => 'B-',
            $mark >= 55.0 => 'C+',
            $mark >= 50.0 => 'C',
            $mark >= 40.0 => 'D',
            default => 'F',
        };
    }
}
