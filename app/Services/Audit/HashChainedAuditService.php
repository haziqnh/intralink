<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Exceptions\AuditChainLockTimeoutException;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class HashChainedAuditService
{
    public const LOCK_NAME = 'intralink_audit_chain';

    public const GENESIS_PREV_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * Appends a redacted, canonically hashed entry to audit_logs.
     * Uses MySQL 8 GET_LOCK + row lock on chain tip to prevent chain forks
     * under concurrent writers, including nested DB transactions.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(
        string $eventType,
        string $subjectType,
        ?int $subjectId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?array $metadata = null,
        ?User $actor = null,
        ?string $actorRole = null,
        ?string $actorIp = null,
        ?string $userAgent = null,
    ): AuditLog {
        $resolvedActor = $actor ?? Auth::guard('external')->user() ?? Auth::guard('web')->user();
        $resolvedRole = $actorRole ?? $this->resolveRole($resolvedActor);
        $resolvedIp = $actorIp ?? (app()->runningInConsole() ? '127.0.0.1' : request()->ip());
        $resolvedUa = $userAgent ?? (app()->runningInConsole() ? 'cli' : (string) request()->userAgent());
        $uaHash = $resolvedUa !== '' ? hash('sha256', $resolvedUa) : null;

        $redactedBefore = AuditRedactor::redact($before);
        $redactedAfter = AuditRedactor::redact($after);
        $redactedMeta = AuditRedactor::redact($metadata);

        $eventUuid = (string) Str::uuid();
        $createdAt = CarbonImmutable::now('UTC');
        $isMysql = DB::getDriverName() === 'mysql';
        $inOuterTx = DB::transactionLevel() > 0;
        $lockAcquired = false;

        if ($isMysql && ! $this->isLockHeldByCurrentConnection()) {
            $row = DB::selectOne('SELECT GET_LOCK(?, 10) AS acquired', [self::LOCK_NAME]);
            if ((int) ($row->acquired ?? 0) !== 1) {
                throw new AuditChainLockTimeoutException();
            }
            $lockAcquired = true;
        }

        $releaseLock = static function () use ($isMysql): void {
            if ($isMysql) {
                try {
                    DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [self::LOCK_NAME]);
                } catch (Throwable) {
                    // Best-effort cleanup; session disconnect also releases advisory locks.
                }
            }
        };

        try {
            $tip = DB::table('audit_logs')
                ->select(['seq_no', 'hash'])
                ->orderByDesc('seq_no')
                ->limit(1)
                ->lockForUpdate()
                ->first();

            $prevHash = $tip !== null ? (string) $tip->hash : self::GENESIS_PREV_HASH;

            $hash = $this->computeHash(
                eventUuid: $eventUuid,
                eventType: $eventType,
                actorId: $resolvedActor?->id,
                actorRole: $resolvedRole,
                actorIp: $resolvedIp,
                userAgentHash: $uaHash,
                subjectType: $subjectType,
                subjectId: $subjectId,
                beforeValues: $redactedBefore,
                afterValues: $redactedAfter,
                reason: $reason,
                metadata: $redactedMeta,
                createdAt: $createdAt,
                prevHash: $prevHash,
            );

            $seqNo = DB::table('audit_logs')->insertGetId([
                'event_uuid' => $eventUuid,
                'event_type' => $eventType,
                'actor_id' => $resolvedActor?->id,
                'actor_role' => $resolvedRole,
                'actor_ip' => $resolvedIp,
                'user_agent_hash' => $uaHash,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'before_values' => $redactedBefore !== null ? CanonicalJson::encode($redactedBefore) : null,
                'after_values' => $redactedAfter !== null ? CanonicalJson::encode($redactedAfter) : null,
                'reason' => $reason !== null ? mb_substr($reason, 0, 500) : null,
                'metadata' => $redactedMeta !== null ? CanonicalJson::encode($redactedMeta) : null,
                'prev_hash' => $prevHash,
                'hash' => $hash,
                'created_at' => $createdAt->format('Y-m-d H:i:s.u'),
            ], 'seq_no');

            if ($lockAcquired && $inOuterTx) {
                DB::afterCommit($releaseLock);
                DB::afterRollBack($releaseLock);
            } elseif ($lockAcquired) {
                $releaseLock();
            }

            return AuditLog::query()->findOrFail($seqNo);
        } catch (Throwable $e) {
            if ($lockAcquired && ! $inOuterTx) {
                $releaseLock();
            }

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>|null  $beforeValues
     * @param  array<string, mixed>|null  $afterValues
     * @param  array<string, mixed>|null  $metadata
     */
    public function computeHash(
        string $eventUuid,
        string $eventType,
        ?int $actorId,
        string $actorRole,
        ?string $actorIp,
        ?string $userAgentHash,
        string $subjectType,
        ?int $subjectId,
        ?array $beforeValues,
        ?array $afterValues,
        ?string $reason,
        ?array $metadata,
        CarbonImmutable $createdAt,
        string $prevHash,
    ): string {
        $canonicalPayload = [
            'event_uuid' => strtolower($eventUuid),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'actor_role' => $actorRole,
            'actor_ip' => $actorIp,
            'user_agent_hash' => $userAgentHash,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'before_values' => CanonicalJson::normalize($beforeValues),
            'after_values' => CanonicalJson::normalize($afterValues),
            'reason' => $reason,
            'metadata' => CanonicalJson::normalize($metadata),
            'created_at' => $createdAt->utc()->format('Y-m-d\TH:i:s.u\Z'),
        ];

        $canonicalJson = CanonicalJson::encode($canonicalPayload);

        return hash('sha256', $canonicalJson.'|'.$prevHash);
    }

    private function isLockHeldByCurrentConnection(): bool
    {
        $row = DB::selectOne('SELECT IS_USED_LOCK(?) = CONNECTION_ID() AS held_by_me', [self::LOCK_NAME]);

        return (int) ($row->held_by_me ?? 0) === 1;
    }

    private function resolveRole(?User $actor): string
    {
        if (! $actor) {
            return 'system';
        }

        $guard = $actor->getDefaultGuardName();
        $role = $actor->roles()->where('guard_name', $guard)->value('name');

        return is_string($role) && $role !== '' ? $role : ($actor->is_external ? 'external' : 'internal');
    }
}
