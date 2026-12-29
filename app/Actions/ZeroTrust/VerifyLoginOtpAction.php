<?php

declare(strict_types=1);

namespace App\Actions\ZeroTrust;

use App\Enums\ExternalTokenStatus;
use App\Enums\OtpPurpose;
use App\Enums\OtpStatus;
use App\Models\ExternalAccessToken;
use App\Models\ExternalSession;
use App\Models\OtpChallenge;
use App\Services\Audit\HashChainedAuditService;
use App\Services\ZeroTrust\DeviceFingerprintService;
use App\Services\ZeroTrust\Mfa\MfaChannelResolver;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VerifyLoginOtpAction
{
    public function __construct(
        private readonly MfaChannelResolver $mfaResolver,
        private readonly DeviceFingerprintService $fingerprint,
        private readonly HashChainedAuditService $audit,
    ) {}

    /**
     * Atomically verifies LOGIN_MFA OTP, consumes the single-use magic link
     * via lockForUpdate(), and creates a device-bound external session
     * (30-min idle / 4-hr absolute timeout).
     *
     * @return array{session: ExternalSession, device_cookie: string, redirect_path: string}
     */
    public function execute(
        OtpChallenge $challenge,
        string $submittedCode,
        string $laravelSessionId,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): array {
        if ($challenge->purpose !== OtpPurpose::LoginMfa || ! $challenge->external_access_token_id) {
            throw new DomainException('Challenge is not valid for external login.');
        }

        $channel = $this->mfaResolver->resolveByDriver($challenge->channel);

        if (! $channel->verifyChallenge($challenge, $submittedCode)) {
            $challenge->refresh();
            $msg = match ($challenge->status) {
                OtpStatus::Locked => 'Maximum OTP verification attempts reached. Request a new magic link.',
                OtpStatus::Expired => 'OTP code has expired. Request a new magic link.',
                default => 'Invalid 6-digit verification code.',
            };
            throw new DomainException($msg);
        }

        $ip = $ipAddress ?? '127.0.0.1';
        $uaHash = $this->fingerprint->hashUserAgent($userAgent);
        $rawDeviceCookie = $this->fingerprint->generateDeviceToken();
        $deviceCookieHash = $this->fingerprint->hashDeviceToken($rawDeviceCookie);
        $idleMinutes = (int) config('intralink.security.external_idle_timeout_minutes', 30);
        $absMinutes = (int) config('intralink.security.external_absolute_timeout_minutes', 240);

        $session = DB::transaction(function () use (
            $challenge,
            $laravelSessionId,
            $ip,
            $uaHash,
            $deviceCookieHash,
            $idleMinutes,
            $absMinutes
        ): ExternalSession {
            $token = ExternalAccessToken::query()
                ->with(['user', 'contact', 'company'])
                ->lockForUpdate()
                ->findOrFail($challenge->external_access_token_id);

            if ($token->status === ExternalTokenStatus::Consumed) {
                throw new DomainException('This access link has already been consumed.');
            }

            if ($token->status === ExternalTokenStatus::Revoked || $token->revoked_at !== null) {
                throw new DomainException('This access link has been revoked.');
            }

            if ($token->expires_at->isPast()) {
                $token->forceFill(['status' => ExternalTokenStatus::Expired])->save();
                throw new DomainException('This access link has expired.');
            }

            $token->forceFill([
                'status' => ExternalTokenStatus::Consumed,
                'consumed_at' => now(),
                'consumed_ip' => $ip,
                'consumed_ua_hash' => $uaHash,
            ])->save();

            $challenge->forceFill(['status' => OtpStatus::Consumed])->save();

            $extSession = ExternalSession::query()->create([
                'uuid' => (string) Str::uuid(),
                'user_id' => $token->user_id,
                'company_id' => $token->company_id,
                'contact_id' => $token->contact_id,
                'external_access_token_id' => $token->id,
                'laravel_session_id' => $laravelSessionId,
                'device_cookie_hash' => $deviceCookieHash,
                'ua_hash' => $uaHash,
                'last_ip' => $ip,
                'idle_expires_at' => now()->addMinutes($idleMinutes),
                'absolute_expires_at' => now()->addMinutes($absMinutes),
                'last_activity_at' => now(),
            ]);

            $token->user->forceFill(['last_login_at' => now()])->saveQuietly();

            $this->audit->record(
                eventType: 'otp.verified',
                subjectType: 'OtpChallenge',
                subjectId: $challenge->id,
                after: ['challenge_uuid' => $challenge->uuid, 'purpose' => $challenge->purpose->value],
                actor: $token->user,
                actorIp: $ip,
            );

            $this->audit->record(
                eventType: 'external_session.started',
                subjectType: 'ExternalSession',
                subjectId: $extSession->id,
                after: [
                    'session_uuid' => $extSession->uuid,
                    'company_id' => $extSession->company_id,
                    'role_scope' => $token->role_scope,
                    'idle_expires_at' => $extSession->idle_expires_at->utc()->toIso8601String(),
                    'absolute_expires_at' => $extSession->absolute_expires_at->utc()->toIso8601String(),
                ],
                actor: $token->user,
                actorIp: $ip,
            );

            return $extSession;
        });

        $redirectPath = $session->token->role_scope === 'company_hr' ? '/hr' : '/supervisor';

        return [
            'session' => $session,
            'device_cookie' => $rawDeviceCookie,
            'redirect_path' => $redirectPath,
        ];
    }
}
