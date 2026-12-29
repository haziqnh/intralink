<?php

declare(strict_types=1);

namespace App\Enums;

enum ContactCategory: string
{
    case General = 'GENERAL';
    case Hr = 'HR';
    case Training = 'TRAINING';
    case Others = 'OTHERS';
}
