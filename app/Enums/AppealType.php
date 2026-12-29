<?php

declare(strict_types=1);

namespace App\Enums;

enum AppealType: string
{
    case IneligibilityOverride = 'INELIGIBILITY_OVERRIDE';
    case LateApplication = 'LATE_APPLICATION';
    case CompanyChange = 'COMPANY_CHANGE';
    case PlacementIssue = 'PLACEMENT_ISSUE';
    case Other = 'OTHER';
}
