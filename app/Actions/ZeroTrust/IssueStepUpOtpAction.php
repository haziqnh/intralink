<?php

declare(strict_types=1);

namespace App\Actions\ZeroTrust;

use App\Enums\OtpPurpose;
use App\Models\ExternalSession;
use App\Models\OtpChallenge;
use App\Services\ZeroTrust\Mfa\MfaChannelResolver;
use DomainException;

class IssueStepUpOtpAction
{
    public function __construct(
        private readonly MfaChannelResolver $mfaResolver
    ) {}

    public function execute(
        ExternalSession $session,
        OtpPurpose $purpose,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): OtpChallenge {
        if ($purpose === OtpPurpose::LoginMfa) {
            throw new DomainException('Use magic-link flow for LOGIN_MFA.');
        }

        if (! $session->isActive()) {
            throw new DomainException('Your external session has expired or been revoked.');
        }

        $channel = $this->mfaResolver->resolveForUser($session->user);

        return $channel->issueChallenge($session->user, $purpose, [
            'external_session_id' => $session->id,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }
}
