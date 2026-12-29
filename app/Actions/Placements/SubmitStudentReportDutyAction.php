<?php

declare(strict_types=1);

namespace App\Actions\Placements;

use App\Models\Placement;
use Illuminate\Support\Facades\DB;

class SubmitStudentReportDutyAction
{
    public function __construct(
        private readonly ActivateIntraPlacementAction $activator
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Placement $placement, array $data, ?int $proofDocumentId = null): Placement
    {
        DB::transaction(function () use ($placement, $data, $proofDocumentId): void {
            $duty = $placement->reportDuty()->firstOrCreate(['placement_id' => $placement->id]);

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
        });

        return $this->activator->tryActivate($placement);
    }
}
