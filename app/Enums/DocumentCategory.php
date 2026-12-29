<?php

declare(strict_types=1);

namespace App\Enums;

enum DocumentCategory: string
{
    case CoverLetter = 'COVER_LETTER';
    case ReportDutyProof = 'REPORT_DUTY_PROOF';
    case LogbookAttachment = 'LOGBOOK_ATTACHMENT';
    case IndustrialReport = 'INDUSTRIAL_REPORT';
    case AppealSupporting = 'APPEAL_SUPPORTING';
    case PolicySource = 'POLICY_SOURCE';
}
