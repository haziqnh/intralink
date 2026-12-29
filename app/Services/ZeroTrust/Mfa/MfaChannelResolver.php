<?php

declare(strict_types=1);

namespace App\Services\ZeroTrust\Mfa;

use App\Enums\MfaDriver;
use App\Models\User;

class MfaChannelResolver
{
    public function __construct(
        private readonly EmailOtpChannel $emailOtp,
        private readonly TotpChannel $totp,
    ) {}

    public function resolveForUser(User $user): MfaChannelInterface
    {
        $primary = $user->mfaDevices()
            ->where('is_primary', true)
            ->whereNotNull('confirmed_at')
            ->first();

        if ($primary?->driver === MfaDriver::Totp && filled($primary->secret_encrypted)) {
            return $this->totp;
        }

        return $this->emailOtp;
    }

    public function resolveByDriver(MfaDriver $driver): MfaChannelInterface
    {
        return match ($driver) {
            MfaDriver::EmailOtp => $this->emailOtp,
            MfaDriver::Totp => $this->totp,
        };
    }
}
