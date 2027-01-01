<?php

declare(strict_types=1);

namespace App\Actions\Placements;

use App\Enums\PlacementStatus;
use App\Models\Placement;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;

class SubmitStudentReportDutyAction
{
    public function __construct(
        private readonly ActivateIntraPlacementAction $activator,
        private readonly HashChainedAuditService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Placement $placement, array $data, ?int $proofDocumentId = null): Placement
    {
        if (! in_array($placement->status, [PlacementStatus::UsvAssigned, PlacementStatus::ReportDutyPartial], true)) {
            throw new DomainException("Student Report Duty cannot be submitted while placement status is {$placement->status->value}.");
        }

        $actor = auth('web')->user() ?? $placement->studentProfile?->user;

        DB::transaction(function () use ($placement, $data, $proofDocumentId, $actor): void {
            $duty = $placement->reportDuty()->firstOrCreate(['placement_id' => $placement->id]);
            $before = [
                'student_submitted_at' => $duty->student_submitted_at?->toIso8601String(),
                'student_report_duty_date' => $duty->student_report_duty_date?->toDateString(),
            ];

            $duty->forceFill([
                'student_practical_address' => $data['student_practical_address'],
                'student_state' => $data['student_state'],
                'student_city' => $data['student_city'],
                'student_postcode' => $data['student_postcode'],
                'student_contact_no' => $data['student_contact_no'],
                'student_report_duty_date' => $data['student_report_duty_date'],
                'proof_document_id' => $proofDocumentId ?? $duty->proof_document_id,
                'student_submitted_at' => now(),
            ])->save();

            $this->audit->record(
                eventType: 'report_duty.student_submitted',
                subjectType: 'ReportDuty',
                subjectId: $duty->id,
                before: $before,
                after: [
                    'placement_id' => $placement->id,
                    'student_state' => $duty->student_state,
                    'student_city' => $duty->student_city,
                    'student_report_duty_date' => $duty->student_report_duty_date?->toDateString(),
                    'has_proof_document' => $duty->proof_document_id !== null,
                ],
                actor: $actor,
            );
        });

        return $this->activator->tryActivate($placement, $actor);
    }
}
