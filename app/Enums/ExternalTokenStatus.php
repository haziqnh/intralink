<?php

declare(strict_types=1);

namespace App\Enums;

enum ExternalTokenStatus: string
{
    case Issued = 'ISSUED';
    case Clicked = 'CLICKED';
    case OtpPending = 'OTP_PENDING';
    case Consumed = 'CONSUMED';
    case Expired = 'EXPIRED';
    case Revoked = 'REVOKED';
}
