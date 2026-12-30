<?php

declare(strict_types=1);

namespace App\Actions\Logbook;

use App\Enums\LogbookMonthStatus;
use App\Models\LogbookEntry;
use App\Models\LogbookMonth;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AcknowledgeMonthlySummaryAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    public function execute(LogbookMonth $month, User $csvUser, string $remarks): LogbookMonth
    {
        $trimmed = trim($remarks);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Company Supervisor remarks are mandatory when acknowledging a monthly summary.');
        }

        if ($month->status !== LogbookMonthStatus::PendingReview) {
            throw new DomainException("Only PENDING_REVIEW monthly summaries can be acknowledged (current: {$month->status->value}).");
        }

        return DB::transaction(function () use ($month, $csvUser, $trimmed): LogbookMonth {
            $lockedCount = LogbookEntry::query()
                ->where('logbook_month_id', $month->id)
                ->update(['is_locked' => true]);

            $month->forceFill([
                'status' => LogbookMonthStatus::AcknowledgedLocked,
                'csv_acknowledged_by' => $csvUser->id,
                'csv_acknowledged_at' => now(),
                'csv_remarks' => $trimmed,
            ])->save();

            $this->audit->record(
                eventType: 'logbook_month.acknowledged_locked',
                subjectType: 'LogbookMonth',
                subjectId: $month->id,
                before: ['status' => LogbookMonthStatus::PendingReview->value],
                after: [
                    'status' => LogbookMonthStatus::AcknowledgedLocked->value,
                    'entries_locked' => $lockedCount,
                ],
                reason: $trimmed,
                actor: $csvUser,
            );

            return $month->refresh();
        });
    }
}
