<?php

declare(strict_types=1);

namespace App\Enums;

enum RecommendationTargetType: string
{
    case Opening = 'OPENING';
    case CompanyFallback = 'COMPANY_FALLBACK';
}
