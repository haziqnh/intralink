<?php

declare(strict_types=1);

namespace App\Enums;

enum OpeningStatus: string
{
    case Open = 'OPEN';
    case Closed = 'CLOSED';
    case Filled = 'FILLED';
}
