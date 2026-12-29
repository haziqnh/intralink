<?php

declare(strict_types=1);

namespace App\Enums;

enum OtpStatus: string
{
    case Pending = 'PENDING';
    case Verified = 'VERIFIED';
    case Expired = 'EXPIRED';
    case Locked = 'LOCKED';
    case Consumed = 'CONSUMED';
}
