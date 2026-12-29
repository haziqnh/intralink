<?php

declare(strict_types=1);

namespace App\Enums;

enum PresentationStatus: string
{
    case Scheduled = 'SCHEDULED';
    case Rescheduled = 'RESCHEDULED';
    case Completed = 'COMPLETED';
}
