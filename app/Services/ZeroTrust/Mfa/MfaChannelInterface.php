<?php

declare(strict_types=1);

namespace App\Services\ZeroTrust\Mfa;

use App\Enums\MfaDriver;
use App\Enums\OtpPurpose;
use App\Models\OtpChallenge;
use App\Models\User;

interface MfaChannelInterface
{
    public function driver(): MfaDriver;

    /**
     * @param  array<string, mixed>  $context
     */
    public function issueChallenge(User $user, OtpPurpose $purpose, array $context = []): OtpChallenge;

    public function verifyChallenge(OtpChallenge $challenge, string $submittedCode): bool;

    public function supportsEnrollment(): bool;
}
