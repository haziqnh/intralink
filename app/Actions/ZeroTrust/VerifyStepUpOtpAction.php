<?php

declare(strict_types=1);

namespace App\Actions\ZeroTrust;

use App\Enums\OtpPurpose;
use App\Enums\OtpStatus;
use App\Models\ExternalSession;
use App\Models\OtpChallenge;
use App\Services\Audit\HashChainedAuditService;
use App\Services\ZeroTrust\Mfa\MfaChannelResolver;
use DomainException;
use Illuminate\Support\Facades\DB;

class VerifyStepUpOtpAction
{
    public function __construct(
        private readonly MfaChannelResolver $mfaResolver,
        private readonly HashChainedAuditService $audit,
    ) {}

    public function execute(ExternalSession $session, OtpChallenge $challenge, string $submittedCode): ExternalSession
    {
        if ($challenge->external_session_id !== $session->id || $challenge->purpose === OtpPurpose::LoginMfa) {
            throw new DomainException('Step-up challenge does not belong to this active session.');
        }

        $channel = $this->mfaResolver->resolveByDriver($challenge->channel);

        if (! $channel->verifyChallenge($challenge, $submittedCode)) {
            throw new DomainException('Invalid, expired, or locked step-up OTP code.');
        }

        $windowMinutes = (int) config('intralink.security.step_up_window_minutes', 5);

        return DB::transaction(function () use ($session, $challenge, $windowMinutes): ExternalSession {
            $challenge->forceFill(['status' => OtpStatus::Consumed])->save();

            $session->forceFill([
                'step_up_verified_at' => now(),
                'step_up_purpose' => $challenge->purpose->value,
                'step_up_expires_at' => now()->addMinutes($windowMinutes),
            ])->save();

            $this->audit->record(
                eventType: 'otp.step_up_verified',
                subjectType: 'ExternalSession',
                subjectId: $session->id,
                after: [
                    'session_uuid' => $session->uuid,
                    'challenge_uuid' => $challenge->uuid,
                    'purpose' => $challenge->purpose->value,
                    'step_up_expires_at' => $session->step_up_expires_at->utc()->toIso8601String(),
                ],
                actor: $session->user,
            );

            return $session->refresh();
        });
    }

    public function hasValidStepUp(ExternalSession $session, OtpPurpose $purpose): bool
    {
        return $session->step_up_purpose === $purpose->value
            && $session->step_up_expires_at !== null
            && $session->step_up_expires_at->isFuture();
    }

    public function consumeStepUp(ExternalSession $session): void
    {
        $session->forceFill([
            'step_up_verified_at' => null,
            'step_up_purpose' => null,
            'step_up_expires_at' => null,
        ])->save();
    }
}
