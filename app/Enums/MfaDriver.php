<?php

declare(strict_types=1);

namespace App\Enums;

enum MfaDriver: string
{
    case EmailOtp = 'email_otp';
    case Totp = 'totp';
}
