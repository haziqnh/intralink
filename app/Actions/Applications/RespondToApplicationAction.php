<?php

declare(strict_types=1);

namespace App\Actions\Applications;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use InvalidArgumentException;

class RespondToApplicationAction
{
    public const LOCKED_OUT_MESSAGE = 'The student has already accepted an offer from another company. Please contact Unit INTRA for further inquiry.';

    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    /**
     * @param  array<string, mixed>  $offerData
     */
    public function execute(
        Application $application,
        User $hrUser,
        ApplicationStatus $decision,
        array $offerData = []
    ): Application {
        if ($application->status === ApplicationStatus::LockedOut) {
            throw new DomainException(self::LOCKED_OUT_MESSAGE);
        }

        if ($application->status !== ApplicationStatus::Submitted) {
            throw new DomainException("Application cannot be responded to from status {$application->status->value}.");
        }

        if (! in_array($decision, [ApplicationStatus::Offered, ApplicationStatus::RejectedByCompany], true)) {
            throw new InvalidArgumentException('HR decision must be OFFERED or REJECTED_BY_COMPANY.');
        }

        $payload = [
            'status' => $decision,
            'hr_remarks' => $offerData['hr_remarks'] ?? null,
            'hr_responded_by' => $hrUser->id,
            'hr_responded_at' => now(),
        ];

        if ($decision === ApplicationStatus::Offered) {
            $payload = array_merge($payload, [
                'hr_facilities_provided' => (bool) ($offerData['hr_facilities_provided'] ?? false),
                'hr_accommodation_provided' => (bool) ($offerData['hr_accommodation_provided'] ?? false),
                'hr_allowance_amount' => $offerData['hr_allowance_amount'] ?? 0,
                'hr_allowance_frequency' => $offerData['hr_allowance_frequency'] ?? 'MONTHLY',
                'hr_report_same_address' => (bool) ($offerData['hr_report_same_address'] ?? true),
                'student_response_deadline' => $offerData['student_response_deadline'] ?? now()->addDays(7),
            ]);
        }

        $application->forceFill($payload)->save();

        $this->audit->record(
            eventType: $decision === ApplicationStatus::Offered
                ? 'application.offered'
                : 'application.rejected_by_company',
            subjectType: 'Application',
            subjectId: $application->id,
            before: ['status' => ApplicationStatus::Submitted->value],
            after: [
                'status' => $decision->value,
                'reference_no' => $application->reference_no,
                'company_id' => $application->company_id,
            ],
            reason: isset($offerData['hr_remarks']) ? (string) $offerData['hr_remarks'] : null,
            actor: $hrUser,
        );

        return $application->refresh();
    }
}
