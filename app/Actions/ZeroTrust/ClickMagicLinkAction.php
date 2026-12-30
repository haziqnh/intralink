<?php

declare(strict_types=1);

namespace App\Actions\ZeroTrust;

use App\Enums\ExternalTokenStatus;
use App\Enums\OtpPurpose;
use App\Models\ExternalAccessToken;
use App\Models\OtpChallenge;
use App\Services\Audit\HashChainedAuditService;
use App\Services\ZeroTrust\Mfa\MfaChannelResolver;
use DomainException;
use Illuminate\Support\Facades\DB;

class ClickMagicLinkAction
{
    public function __construct(
        private readonly MfaChannelResolver $mfaResolver,
        private readonly HashChainedAuditService $audit,
    ) {}

    /**
     * Validates a clicked signed magic link and transitions it to OTP_PENDING.
     * NEVER authenticates directly — always issues a fresh 6-digit Email OTP challenge.
     */
    public function execute(string $uuid, string $rawToken, ?string $ipAddress = null, ?string $userAgent = null): OtpChallenge
    {
        $submittedHash = hash('sha256', $rawToken);

        $token = DB::transaction(function () use ($uuid, $submittedHash, $ipAddress, $userAgent): ExternalAccessToken {
            $token = ExternalAccessToken::query()
                ->with(['user', 'contact', 'company'])
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->first();

            if (! $token || ! hash_equals($token->token_hash, $submittedHash)) {
                throw new DomainException('Invalid or unrecognized access link.');
            }

            if ($token->status === ExternalTokenStatus::Revoked || $token->revoked_at !== null) {
                throw new DomainException('This access link has been revoked.');
            }

            if ($token->status === ExternalTokenStatus::Consumed) {
                throw new DomainException('This access link has already been used.');
            }

            if ($token->expires_at->isPast()) {
                $token->forceFill(['status' => ExternalTokenStatus::Expired])->save();
                throw new DomainException('This access link has expired.');
            }

            if (! $token->company->isVerified() || ! $token->contact->isVerifiedAndActive()) {
                throw new DomainException('This contact account is no longer active or verified.');
            }

            if (! in_array($token->status, [ExternalTokenStatus::Issued, ExternalTokenStatus::Clicked, ExternalTokenStatus::OtpPending], true)) {
                throw new DomainException('This access link is no longer valid.');
            }

            $token->forceFill([
                'status' => ExternalTokenStatus::OtpPending,
                'clicked_at' => $token->clicked_at ?? now(),
            ])->save();

            $this->audit->record(
                eventType: 'external_token.clicked',
                subjectType: 'ExternalAccessToken',
                subjectId: $token->id,
                after: [
                    'token_uuid' => $token->uuid,
                    'status' => ExternalTokenStatus::OtpPending->value,
                ],
                actor: $token->user,
                actorIp: $ipAddress,
                userAgent: $userAgent,
            );

            return $token;
        });

        $channel = $this->mfaResolver->resolveForUser($token->user);

        return $channel->issueChallenge($token->user, OtpPurpose::LoginMfa, [
            'external_access_token_id' => $token->id,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }
}
