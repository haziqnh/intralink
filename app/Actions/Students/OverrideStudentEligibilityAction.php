<?php

declare(strict_types=1);

namespace App\Actions\Students;

use App\Models\StudentProfile;
use App\Models\User;
use InvalidArgumentException;

class OverrideStudentEligibilityAction
{
    public function execute(StudentProfile $student, User $actor, bool $override, string $remark): StudentProfile
    {
        $trimmed = trim($remark);

        if ($override && mb_strlen($trimmed) < 10) {
            throw new InvalidArgumentException('A justification remark of at least 10 characters is mandatory for an eligibility override.');
        }

        $student->forceFill([
            'eligibility_override' => $override,
            'eligibility_override_remark' => $trimmed !== '' ? $trimmed : null,
            'eligibility_overridden_by' => $override ? $actor->id : null,
            'eligibility_overridden_at' => $override ? now() : null,
        ])->save();

        return $student->refresh();
    }
}
