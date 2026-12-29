<?php

declare(strict_types=1);

namespace App\Enums;

enum LogbookMonthStatus: string
{
    case Draft = 'DRAFT';
    case ReadyToSubmit = 'READY_TO_SUBMIT';
    case PendingReview = 'PENDING_REVIEW';
    case AcknowledgedLocked = 'ACKNOWLEDGED_LOCKED';
}
