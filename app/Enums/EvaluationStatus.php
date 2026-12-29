<?php

declare(strict_types=1);

namespace App\Enums;

enum EvaluationStatus: string
{
    case NotStarted = 'NOT_STARTED';
    case Draft = 'DRAFT';
    case SubmittedLocked = 'SUBMITTED_LOCKED';
    case AmendmentRequested = 'AMENDMENT_REQUESTED';
    case UnlockedForRevision = 'UNLOCKED_FOR_REVISION';
    case ResubmittedLocked = 'RESUBMITTED_LOCKED';

    public function isLocked(): bool
    {
        return in_array($this, [self::SubmittedLocked, self::AmendmentRequested, self::ResubmittedLocked], true);
    }
}
