<?php

declare(strict_types=1);

namespace App\Actions\Logbook;

use App\Exceptions\ImmutableRecordException;
use App\Models\LogbookEntry;
use App\Models\LogbookMonth;
use App\Models\Placement;
use Carbon\Carbon;
use DomainException;

class SaveDailyEntryAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Placement $placement, array $data, ?LogbookEntry $existing = null): LogbookEntry
    {
        if ($existing && ($existing->is_locked || $existing->month->isLocked())) {
            throw new ImmutableRecordException('This daily logbook entry is locked after Company Supervisor acknowledgement.');
        }

        $date = Carbon::parse($data['entry_date'])->toDateString();

        $month = LogbookMonth::query()
            ->where('placement_id', $placement->id)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->first();

        if (! $month) {
            throw new DomainException('Selected date is outside your active placement 4-week rolling logbook windows.');
        }

        if ($month->isLocked()) {
            throw new ImmutableRecordException("Month-{$month->month_number} is already ACKNOWLEDGED and locked.");
        }

        if ($existing) {
            $existing->forceFill([
                'logbook_month_id' => $month->id,
                'entry_date' => $date,
                'title' => $data['title'],
                'task_description' => $data['task_description'],
                'activities_produced' => $data['activities_produced'],
                'comments_conclusion' => $data['comments_conclusion'],
            ])->save();

            return $existing->refresh();
        }

        return LogbookEntry::query()->create([
            'placement_id' => $placement->id,
            'logbook_month_id' => $month->id,
            'entry_date' => $date,
            'title' => $data['title'],
            'task_description' => $data['task_description'],
            'activities_produced' => $data['activities_produced'],
            'comments_conclusion' => $data['comments_conclusion'],
            'ai_assisted' => (bool) ($data['ai_assisted'] ?? false),
            'is_locked' => false,
        ]);
    }
}
