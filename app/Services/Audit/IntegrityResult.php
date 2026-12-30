<?php

declare(strict_types=1);

namespace App\Services\Audit;

final readonly class IntegrityResult
{
    public function __construct(
        public bool $intact,
        public int $checkedCount,
        public int $lastSeqNo,
        public string $tipHash,
        public float $durationMs,
        public ?int $brokenSeqNo = null,
        public ?string $failureReason = null,
    ) {}

    public static function passed(int $checkedCount, int $lastSeqNo, string $tipHash, float $durationMs): self
    {
        return new self(true, $checkedCount, $lastSeqNo, $tipHash, $durationMs);
    }

    public static function failed(int $brokenSeqNo, string $reason, int $checkedCount, float $durationMs): self
    {
        return new self(false, $checkedCount, $brokenSeqNo, '', $durationMs, $brokenSeqNo, $reason);
    }
}
