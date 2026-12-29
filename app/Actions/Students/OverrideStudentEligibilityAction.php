<?php

declare(strict_types=1);

namespace App\Actions\Students;

use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use InvalidArgumentException;

class OverrideStudentEligibilityAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    public function execute(StudentProfile $student, User $actor, bool $override, string $remark): StudentProfile
    {
        $trimmed = trim($remark);

        if ($override && mb_strlen($trimmed) < 10) {
            throw new InvalidArgumentException('A justification remark of at least 10 characters is mandatory for an eligibility override.');
        }

        $before = ['eligibility_override' => $student->eligibility_override];

        $student->forceFill([
            'eligibility_override' => $override,
            'eligibility_override_remark' => $trimmed !== '' ? $trimmed : null,
            'eligibility_overridden_by' => $override ? $actor->id : null,
            'eligibility_overridden_at' => $override ? now() : null,
        ])->save();

        $this->audit->record(
            eventType: 'student.eligibility_overridden',
            subjectType: 'StudentProfile',
            subjectId: $student->id,
            before: $before,
            after: ['eligibility_override' => $override],
            reason: $trimmed,
            actor: $actor,
        );

        return $student->refresh();
    }
}
