<?php

declare(strict_types=1);

namespace App\Actions\Placements;

use App\Actions\ZeroTrust\IssueExternalMagicLinkAction;
use App\Enums\EvaluationStatus;
use App\Enums\EvaluationType;
use App\Enums\LogbookMonthStatus;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\LogbookMonth;
use App\Models\Placement;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class ActivateIntraPlacementAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit,
        private readonly IssueExternalMagicLinkAction $issueMagicLink,
    ) {}

    /**
     * Transitions placement to INTRA_ACTIVE once BOTH Student & CHR Report Duty
     * are submitted AND the assigned CSV contact is VERIFIED & active.
     * Generates 4-week rolling logbook_months, initializes EVAL_1 / EVAL_2 rows,
     * records placement.intra_activated audit event, and dispatches a [CSV] magic link.
     */
    public function tryActivate(Placement $placement, ?User $actor = null): Placement
    {
        $activated = false;
        $csvToInvite = null;

        $result = DB::transaction(function () use ($placement, $actor, &$activated, &$csvToInvite): Placement {
            $locked = Placement::query()
                ->with(['reportDuty.assignedCsvContact.user', 'reportDuty.assignedCsvContact.company', 'application'])
                ->lockForUpdate()
                ->findOrFail($placement->id);
            $duty = $locked->reportDuty;

            if (! $duty) {
                throw new DomainException('Report Duty record is missing.');
            }

            if ($locked->status === PlacementStatus::IntraActive) {
                return $locked;
            }

            if (! in_array($locked->status, [PlacementStatus::UsvAssigned, PlacementStatus::ReportDutyPartial], true)) {
                throw new DomainException("Placement in status {$locked->status->value} is not eligible for Report Duty activation.");
            }

            $csv = $duty->assignedCsvContact;

            if (! $duty->isDualSubmitted() || ! $csv || ! $csv->isVerifiedAndActive()) {
                if ($locked->status !== PlacementStatus::ReportDutyPartial) {
                    $locked->forceFill(['status' => PlacementStatus::ReportDutyPartial])->save();
                }

                return $locked->refresh();
            }

            $previousStatus = $locked->status->value;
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

            $this->audit->record(
                eventType: 'placement.intra_activated',
                subjectType: 'Placement',
                subjectId: $locked->id,
                before: ['status' => $previousStatus],
                after: [
                    'status' => PlacementStatus::IntraActive->value,
                    'csv_contact_id' => $csv->id,
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'logbook_months_count' => $monthCount,
                ],
                actor: $actor,
            );

            $activated = true;
            $csvToInvite = $csv;

            return $locked->refresh();
        });

        if (
            $activated
            && $csvToInvite !== null
            && $csvToInvite->isVerifiedAndActive()
            && $csvToInvite->company?->isVerified()
            && $csvToInvite->user?->is_external
            && $csvToInvite->user->hasRole(UserRole::CompanySupervisor->value, 'external')
        ) {
            $this->issueMagicLink->execute(
                contact: $csvToInvite,
                roleScope: UserRole::CompanySupervisor,
                actionScope: 'PLACEMENT_ACTIVE',
                placementScopeIds: [$result->id],
                issuedBy: $actor,
            );
        }

        return $result;
    }
}
