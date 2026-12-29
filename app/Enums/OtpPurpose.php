<?php

declare(strict_types=1);

namespace App\Enums;

enum OtpPurpose: string
{
    case LoginMfa = 'LOGIN_MFA';
    case StepUpAcceptance = 'STEP_UP_ACCEPTANCE';
    case StepUpEvaluation = 'STEP_UP_EVALUATION';
    case StepUpAmendment = 'STEP_UP_AMENDMENT';
}
