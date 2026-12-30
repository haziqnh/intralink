<?php

declare(strict_types=1);

namespace App\Actions\Audit;

use App\Services\Audit\HashChainedAuditService;
use App\Services\Audit\IntegrityResult;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class VerifyAuditChainAction
{
    public function __construct(
        private readonly HashChainedAuditService $auditService
    ) {}

    /**
     * Streams audit_logs in ascending seq_no order (O(1) memory) and
     * verifies sequence monotonicity, prev_hash linkage, and canonical SHA-256 hash.
     */
    public function execute(): IntegrityResult
    {
        $started = microtime(true);
        $expectedPrevHash = HashChainedAuditService::GENESIS_PREV_HASH;
        $lastSeqNo = 0;
        $checked = 0;

        foreach (DB::table('audit_logs')->orderBy('seq_no')->cursor() as $row) {
            $seqNo = (int) $row->seq_no;

            if ($lastSeqNo > 0 && $seqNo <= $lastSeqNo) {
                return IntegrityResult::failed($seqNo, 'SEQUENCE_BROKEN', $checked, $this->elapsedMs($started));
            }

            if (! hash_equals($expectedPrevHash, (string) $row->prev_hash)) {
                return IntegrityResult::failed($seqNo, 'PREV_HASH_MISMATCH', $checked, $this->elapsedMs($started));
            }

            $before = $row->before_values !== null ? json_decode((string) $row->before_values, true, 512, JSON_THROW_ON_ERROR) : null;
            $after = $row->after_values !== null ? json_decode((string) $row->after_values, true, 512, JSON_THROW_ON_ERROR) : null;
            $meta = $row->metadata !== null ? json_decode((string) $row->metadata, true, 512, JSON_THROW_ON_ERROR) : null;
            $createdAt = CarbonImmutable::parse((string) $row->created_at, 'UTC');

            $recomputed = $this->auditService->computeHash(
                eventUuid: (string) $row->event_uuid,
                eventType: (string) $row->event_type,
                actorId: $row->actor_id !== null ? (int) $row->actor_id : null,
                actorRole: (string) $row->actor_role,
                actorIp: $row->actor_ip !== null ? (string) $row->actor_ip : null,
                userAgentHash: $row->user_agent_hash !== null ? (string) $row->user_agent_hash : null,
                subjectType: (string) $row->subject_type,
                subjectId: $row->subject_id !== null ? (int) $row->subject_id : null,
                beforeValues: is_array($before) ? $before : null,
                afterValues: is_array($after) ? $after : null,
                reason: $row->reason !== null ? (string) $row->reason : null,
                metadata: is_array($meta) ? $meta : null,
                createdAt: $createdAt,
                prevHash: (string) $row->prev_hash,
            );

            if (! hash_equals($recomputed, (string) $row->hash)) {
                return IntegrityResult::failed($seqNo, 'ROW_HASH_TAMPERED', $checked, $this->elapsedMs($started));
            }

            $expectedPrevHash = (string) $row->hash;
            $lastSeqNo = $seqNo;
            $checked++;
        }

        return IntegrityResult::passed($checked, $lastSeqNo, $expectedPrevHash, $this->elapsedMs($started));
    }

    private function elapsedMs(float $started): float
    {
        return round((microtime(true) - $started) * 1000, 2);
    }
}
