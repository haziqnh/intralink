<?php

declare(strict_types=1);

namespace App\Enums;

enum PlacementStatus: string
{
    case Confirmed = 'CONFIRMED';
    case UsvAssigned = 'USV_ASSIGNED';
    case ReportDutyPartial = 'REPORT_DUTY_PARTIAL';
    case IntraActive = 'INTRA_ACTIVE';
    case Completed = 'COMPLETED';
    case Graded = 'GRADED';
    case Terminated = 'TERMINATED';
}
