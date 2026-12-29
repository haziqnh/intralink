<?php

declare(strict_types=1);

namespace App\Actions\Logbook;

use App\Enums\LogbookMonthStatus;
use App\Exceptions\ImmutableRecordException;
use App\Exceptions\InsufficientLogbookEntriesException;
use App\Models\LogbookMonth;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use InvalidArgumentException;

class SubmitMonthlySummaryAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    public function execute(
        LogbookMonth $month,
        User $studentUser,
        string $title,
        string $studentRemarks,
        bool $aiAssisted = false
    ): LogbookMonth {
        if ($month->isLocked()) {
            throw new ImmutableRecordException("Month-{$month->month_number} is already ACKNOWLEDGED and locked.");
        }

        if ($month->entries()->count() === 0) {
            throw new InsufficientLogbookEntriesException("Month-{$month->month_number} requires at least 1 saved daily entry before submission.");
        }

        if (trim($title) === '' || mb_strlen(trim($studentRemarks)) < 20) {
            throw new InvalidArgumentException('Please provide a summary title and student remarks (minimum 20 characters).');
        }

        $before = ['status' => $month->status->value];

        $month->forceFill([
            'title' => trim($title),
            'student_remarks' => trim($studentRemarks),
            'ai_summary_assisted' => $aiAssisted,
            'status' => LogbookMonthStatus::PendingReview,
            'submitted_at' => now(),
        ])->save();

        $this->audit->record(
            eventType: 'logbook_month.submitted',
            subjectType: 'LogbookMonth',
            subjectId: $month->id,
            before: $before,
            after: [
                'status' => LogbookMonthStatus::PendingReview->value,
                'month_number' => $month->month_number,
                'ai_summary_assisted' => $aiAssisted,
            ],
            actor: $studentUser,
        );

        return $month->refresh();
    }
}
