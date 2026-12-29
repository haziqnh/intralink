<?php

declare(strict_types=1);

namespace App\Actions\Placements;

use App\Enums\EvaluationStatus;
use App\Enums\EvaluationType;
use App\Enums\LogbookMonthStatus;
use App\Enums\PlacementStatus;
use App\Models\Evaluation;
use App\Models\LogbookMonth;
use App\Models\Placement;
use App\Models\SystemSetting;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class ActivateIntraPlacementAction
{
    /**
     * Transitions placement to INTRA_ACTIVE once BOTH Student & CHR Report Duty
     * are submitted AND the assigned CSV contact is VERIFIED & active.
     * Generates 4-week rolling logbook_months and initializes EVAL_1 / EVAL_2 rows.
     */
    public function tryActivate(Placement $placement): Placement
    {
        return DB::transaction(function () use ($placement): Placement {
            $locked = Placement::query()->with(['reportDuty.assignedCsvContact', 'application'])->lockForUpdate()->findOrFail($placement->id);
            $duty = $locked->reportDuty;

            if (! $duty) {
                throw new DomainException('Report Duty record is missing.');
            }

            if ($locked->status === PlacementStatus::IntraActive) {
                return $locked;
            }

            $csv = $duty->assignedCsvContact;

            if (! $duty->isDualSubmitted() || ! $csv || ! $csv->isVerifiedAndActive()) {
                $locked->forceFill(['status' => PlacementStatus::ReportDutyPartial])->save();

                return $locked->refresh();
            }

            $startDate = Carbon::parse($duty->student_report_duty_date ?? now())->startOfDay();
            $durationWeeks = $locked->application->duration_weeks ?: 24;
            $endDate = $startDate->copy()->addDays(($durationWeeks * 7) - 1);

            $locked->forceFill([
                'csv_contact_id' => $csv->id,
                'status' => PlacementStatus::IntraActive,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ])->save();

            // Generate 4-week rolling cycles (default 28 days)
            $rollingDays = (int) SystemSetting::getValue('logbook.rolling_days', config('intralink.defaults.logbook_rolling_days', 28));
            $monthCount = (int) ceil(($durationWeeks * 7) / max(7, $rollingDays));
            $cursor = $startDate->copy();

            for ($m = 1; $m <= $monthCount; $m++) {
                $cycleEnd = $cursor->copy()->addDays($rollingDays - 1);
                if ($cycleEnd->greaterThan($endDate)) {
                    $cycleEnd = $endDate->copy();
                }

                LogbookMonth::query()->firstOrCreate(
                    [
                        'placement_id' => $locked->id,
                        'month_number' => $m,
                    ],
                    [
                        'start_date' => $cursor->toDateString(),
                        'end_date' => $cycleEnd->toDateString(),
                        'status' => LogbookMonthStatus::Draft,
                    ]
                );

                $cursor = $cycleEnd->copy()->addDay();
                if ($cursor->greaterThan($endDate)) {
                    break;
                }
            }

            // Initialize Evaluation 1 & Evaluation 2 rows
            foreach ([EvaluationType::Eval1, EvaluationType::Eval2] as $evalType) {
                Evaluation::query()->firstOrCreate(
                    [
                        'placement_id' => $locked->id,
                        'eval_type' => $evalType->value,
                    ],
                    [
                        'evaluator_user_id' => $csv->user_id,
                        'status' => EvaluationStatus::NotStarted,
                    ]
                );
            }

            return $locked->refresh();
        });
    }
}
