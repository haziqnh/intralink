<?php

declare(strict_types=1);

namespace App\Enums;

enum ApplicationStatus: string
{
    case Submitted = 'SUBMITTED';
    case Offered = 'OFFERED';
    case RejectedByCompany = 'REJECTED_BY_COMPANY';
    case AcceptedByStudent = 'ACCEPTED_BY_STUDENT';
    case DeclinedByStudent = 'DECLINED_BY_STUDENT';
    case LockedOut = 'LOCKED_OUT';
    case Withdrawn = 'WITHDRAWN';

    public function isActive(): bool
    {
        return in_array($this, [self::Submitted, self::Offered], true);
    }
}
