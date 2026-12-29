<?php

declare(strict_types=1);

namespace App\Services\ZeroTrust\Mfa;

use App\Enums\MfaDriver;
use App\Enums\OtpPurpose;
use App\Enums\OtpStatus;
use App\Mail\ExternalOtpMail;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EmailOtpChannel implements MfaChannelInterface
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    public function driver(): MfaDriver
    {
        return MfaDriver::EmailOtp;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function issueChallenge(User $user, OtpPurpose $purpose, array $context = []): OtpChallenge
    {
        $ttlMinutes = (int) config('intralink.security.otp_ttl_minutes', 5);
        $maxAttempts = (int) config('intralink.security.otp_max_attempts', 5);
        $uuid = (string) Str::uuid();
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $codeHash = hash_hmac('sha256', $uuid.'|'.$code, (string) config('app.key'));

        $ip = (string) ($context['ip_address'] ?? request()->ip() ?? '127.0.0.1');
        $ua = (string) ($context['user_agent'] ?? request()->userAgent() ?? 'unknown');

        $challenge = OtpChallenge::query()->create([
            'uuid' => $uuid,
            'user_id' => $user->id,
            'external_access_token_id' => $context['external_access_token_id'] ?? null,
            'external_session_id' => $context['external_session_id'] ?? null,
            'purpose' => $purpose,
            'channel' => MfaDriver::EmailOtp,
            'code_hash' => $codeHash,
            'attempts' => 0,
            'max_attempts' => $maxAttempts,
            'status' => OtpStatus::Pending,
            'expires_at' => now()->addMinutes($ttlMinutes),
            'ip_address' => $ip,
            'ua_hash' => hash('sha256', strtolower(trim($ua))),
        ]);

        // Local Mailpit delivery — never logs plaintext OTP code to audit_logs!
        Mail::to($user->email)->send(new ExternalOtpMail(
            recipientName: $user->name,
            code: $code,
            purpose: $purpose,
            ttlMinutes: $ttlMinutes,
        ));

        $this->audit->record(
            eventType: 'otp.issued',
            subjectType: 'OtpChallenge',
            subjectId: $challenge->id,
            after: [
                'challenge_uuid' => $challenge->uuid,
                'purpose' => $purpose->value,
                'channel' => MfaDriver::EmailOtp->value,
                'expires_at' => $challenge->expires_at->utc()->toIso8601String(),
            ],
            actor: $user,
            actorIp: $ip,
            userAgent: $ua,
        );

        return $challenge;
    }

    public function verifyChallenge(OtpChallenge $challenge, string $submittedCode): bool
    {
        $cleanCode = preg_replace('/\D/', '', $submittedCode) ?? '';

        return DB::transaction(function () use ($challenge, $cleanCode): bool {
            $locked = OtpChallenge::query()->lockForUpdate()->findOrFail($challenge->id);

            if ($locked->status !== OtpStatus::Pending) {
                return false;
            }

            if ($locked->expires_at->isPast()) {
                $locked->forceFill(['status' => OtpStatus::Expired])->save();

                return false;
            }

            if ($locked->attempts >= $locked->max_attempts) {
                $locked->forceFill(['status' => OtpStatus::Locked])->save();

                return false;
            }

            $expected = hash_hmac('sha256', $locked->uuid.'|'.$cleanCode, (string) config('app.key'));

            if (! hash_equals($locked->code_hash, $expected)) {
                $newAttempts = $locked->attempts + 1;
                $newStatus = $newAttempts >= $locked->max_attempts ? OtpStatus::Locked : OtpStatus::Pending;

                $locked->forceFill([
                    'attempts' => $newAttempts,
                    'status' => $newStatus,
                ])->save();

                $this->audit->record(
                    eventType: $newStatus === OtpStatus::Locked ? 'otp.locked' : 'otp.failed',
                    subjectType: 'OtpChallenge',
                    subjectId: $locked->id,
                    after: [
                        'challenge_uuid' => $locked->uuid,
                        'attempts' => $newAttempts,
                        'status' => $newStatus->value,
                    ],
                    actor: $locked->user,
                );

                return false;
            }

            $locked->forceFill([
                'attempts' => $locked->attempts + 1,
                'status' => OtpStatus::Verified,
                'verified_at' => now(),
            ])->save();

            return true;
        });
    }

    public function supportsEnrollment(): bool
    {
        return false;
    }
}
