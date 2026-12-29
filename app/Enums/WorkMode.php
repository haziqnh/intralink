<?php

declare(strict_types=1);

namespace App\Enums;

enum WorkMode: string
{
    case OnSite = 'ON_SITE';
    case Hybrid = 'HYBRID';
    case Wfh = 'WFH';
}
