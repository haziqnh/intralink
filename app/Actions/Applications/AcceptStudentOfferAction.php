<?php

declare(strict_types=1);

namespace App\Actions\Applications;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;

class AcceptStudentOfferAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}
    /**
     * Atomically accepts one OFFERED application and locks out all sibling
     * SUBMITTED/OFFERED applications for the same student & semester.
     *
     * @return array{accepted: Application, locked_out_count: int}
     */
    public function execute(Application $application): array
    {
        return DB::transaction(function () use ($application): array {
            $siblings = Application::query()
                ->where('student_profile_id', $application->student_profile_id)
                ->where('semester_id', $application->semester_id)
                ->lockForUpdate()
                ->get();

            $target = $siblings->firstWhere('id', $application->id);

            if (! $target || $target->status !== ApplicationStatus::Offered) {
                throw new DomainException('Only an OFFERED application can be accepted.');
            }

            if ($target->student_response_deadline !== null && $target->student_response_deadline->isPast()) {
                throw new DomainException('The response deadline for this offer has expired.');
            }

            if ($siblings->contains(fn (Application $app): bool => $app->status === ApplicationStatus::AcceptedByStudent)) {
                throw new DomainException('You have already accepted another offer for this semester.');
            }

            $target->forceFill([
                'status' => ApplicationStatus::AcceptedByStudent,
                'student_responded_at' => now(),
            ])->save();

            $this->audit->record(
                eventType: 'application.accepted',
                subjectType: 'Application',
                subjectId: $target->id,
                before: ['status' => ApplicationStatus::Offered->value],
                after: ['status' => ApplicationStatus::AcceptedByStudent->value],
            );

            $lockedOutCount = 0;

            foreach ($siblings as $sibling) {
                if ($sibling->id === $target->id) {
                    continue;
                }

                if ($sibling->status->isActive()) {
                    $prev = $sibling->status->value;
                    $sibling->forceFill([
                        'status' => ApplicationStatus::LockedOut,
                    ])->save();
                    $this->audit->record(
                        eventType: 'application.locked_out',
                        subjectType: 'Application',
                        subjectId: $sibling->id,
                        before: ['status' => $prev],
                        after: ['status' => ApplicationStatus::LockedOut->value],
                        reason: "Sibling offer {$target->reference_no} accepted.",
                    );
                    $lockedOutCount++;
                }
            }

            return [
                'accepted' => $target->refresh(),
                'locked_out_count' => $lockedOutCount,
            ];
        });
    }
}
