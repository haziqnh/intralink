<?php

declare(strict_types=1);

namespace App\Actions\ZeroTrust;

use App\Enums\ExternalTokenStatus;
use App\Models\ExternalAccessToken;
use App\Models\ExternalSession;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RevokeExternalAccessAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    /**
     * Revokes a magic link token AND immediately terminates all derived
     * external_sessions + deletes matching Laravel database session rows.
     */
    public function revokeToken(ExternalAccessToken $token, User $actor, string $reason): int
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException('A revocation reason is required.');
        }

        return DB::transaction(function () use ($token, $actor, $trimmed): int {
            $token->forceFill([
                'status' => ExternalTokenStatus::Revoked,
                'revoked_at' => now(),
                'revoked_by' => $actor->id,
                'revoke_reason' => mb_substr($trimmed, 0, 255),
            ])->save();

            $sessions = ExternalSession::query()
                ->where('external_access_token_id', $token->id)
                ->whereNull('revoked_at')
                ->get();

            foreach ($sessions as $session) {
                $this->terminateSessionRow($session, $actor, $trimmed);
            }

            $this->audit->record(
                eventType: 'external_token.revoked',
                subjectType: 'ExternalAccessToken',
                subjectId: $token->id,
                after: [
                    'token_uuid' => $token->uuid,
                    'company_id' => $token->company_id,
                    'terminated_sessions' => $sessions->count(),
                ],
                reason: $trimmed,
                actor: $actor,
            );

            return $sessions->count();
        });
    }

    public function revokeSession(ExternalSession $session, User $actor, string $reason): void
    {
        DB::transaction(function () use ($session, $actor, $reason): void {
            $this->terminateSessionRow($session, $actor, $reason);

            $this->audit->record(
                eventType: 'external_session.revoked',
                subjectType: 'ExternalSession',
                subjectId: $session->id,
                after: [
                    'session_uuid' => $session->uuid,
                    'company_id' => $session->company_id,
                ],
                reason: $reason,
                actor: $actor,
            );
        });
    }

    private function terminateSessionRow(ExternalSession $session, User $actor, string $reason): void
    {
        $session->forceFill([
            'revoked_at' => now(),
            'revoked_by' => $actor->id,
            'revoke_reason' => mb_substr($reason, 0, 255),
        ])->save();

        // Immediate cutoff in Laravel database sessions table
        DB::table('sessions')->where('id', $session->laravel_session_id)->delete();
    }
}
