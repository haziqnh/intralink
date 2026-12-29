<?php

declare(strict_types=1);

namespace App\Services\ZeroTrust\Mfa;

use App\Enums\MfaDriver;
use App\Enums\OtpPurpose;
use App\Exceptions\MfaDriverNotConfiguredException;
use App\Models\OtpChallenge;
use App\Models\User;

/**
 * Pluggable RFC 6238 TOTP Authenticator App architecture stub.
 * Schema (mfa_devices.secret_encrypted, recovery_codes_encrypted) is already provisioned;
 * enroll via Authenticator app in a future release without changing controllers or flows.
 */
class TotpChannel implements MfaChannelInterface
{
    public function driver(): MfaDriver
    {
        return MfaDriver::Totp;
    }

    public function issueChallenge(User $user, OtpPurpose $purpose, array $context = []): OtpChallenge
    {
        throw new MfaDriverNotConfiguredException('TOTP Authenticator driver is a pluggable stub; use email_otp.');
    }

    public function verifyChallenge(OtpChallenge $challenge, string $submittedCode): bool
    {
        throw new MfaDriverNotConfiguredException('TOTP Authenticator driver is a pluggable stub; use email_otp.');
    }

    public function supportsEnrollment(): bool
    {
        return true;
    }
}
