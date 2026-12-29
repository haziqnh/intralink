<?php

declare(strict_types=1);

namespace App\Enums;

enum AllowanceFrequency: string
{
    case Daily = 'DAILY';
    case Weekly = 'WEEKLY';
    case Monthly = 'MONTHLY';
}
