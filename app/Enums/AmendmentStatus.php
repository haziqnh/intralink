<?php

declare(strict_types=1);

namespace App\Enums;

enum AmendmentStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Completed = 'COMPLETED';
    case Expired = 'EXPIRED';
}
