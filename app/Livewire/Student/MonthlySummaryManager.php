<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Logbook\GenerateMonthlySummaryAction;
use App\Actions\Logbook\SubmitMonthlySummaryAction;
use App\Models\LogbookMonth;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Throwable;

class MonthlySummaryManager extends Component
{
    public ?int $selectedMonthId = null;

    public string $title = '';

    public string $student_remarks = '';

    public bool $aiSummaryAssisted = false;

    public bool $limitedEntriesWarning = false;

    /** @var list<string> */
    public array $groundedDates = [];

    /** @var list<string> */
    public array $keyAccomplishments = [];

    public ?string $flash = null;

    public ?string $error = null;

    public function mount(): void
    {
        $placement = auth('web')->user()->studentProfile?->placements()->with('logbookMonths')->latest()->first();
        $firstEditable = $placement?->logbookMonths->first(fn (LogbookMonth $m) => ! $m->isLocked())
            ?? $placement?->logbookMonths->first();

        if ($firstEditable) {
            $this->selectMonth($firstEditable->id);
        }
    }

    public function selectMonth(int $monthId): void
    {
        $this->reset(['flash', 'error', 'limitedEntriesWarning', 'groundedDates', 'keyAccomplishments']);
        $this->selectedMonthId = $monthId;

        $month = LogbookMonth::query()->find($monthId);
        if ($month) {
            $this->title = (string) ($month->title ?? '');
            $this->student_remarks = (string) ($month->student_remarks ?? '');
            $this->aiSummaryAssisted = (bool) $month->ai_summary_assisted;
        }
    }

    public function generateSummary(GenerateMonthlySummaryAction $generator): void
    {
        $this->reset(['flash', 'error', 'limitedEntriesWarning', 'groundedDates', 'keyAccomplishments']);

        try {
            $placement = auth('web')->user()->studentProfile()->firstOrFail()->placements()->latest()->firstOrFail();
            $month = LogbookMonth::query()->where('placement_id', $placement->id)->findOrFail($this->selectedMonthId);

            $draft = $generator->execute($placement, $month);
            $this->title = $draft['suggested_title'];
            $this->student_remarks = $draft['student_remarks'];
            $this->groundedDates = $draft['grounded_entry_dates'];
            $this->keyAccomplishments = $draft['key_accomplishments'];
            $this->limitedEntriesWarning = $draft['limited_entries_warning'];
            $this->aiSummaryAssisted = true;
            $this->flash = "AI Monthly Summary drafted from {$draft['entry_count']} saved daily entries ({$draft['provider']}). Review and edit carefully before submitting to your Company Supervisor.";
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function submitToSupervisor(SubmitMonthlySummaryAction $action): void
    {
        $this->reset(['flash', 'error']);

        try {
            $placement = auth('web')->user()->studentProfile()->firstOrFail()->placements()->latest()->firstOrFail();
            $month = LogbookMonth::query()->where('placement_id', $placement->id)->findOrFail($this->selectedMonthId);
            $action->execute($month, auth('web')->user(), $this->title, $this->student_remarks, $this->aiSummaryAssisted);
            $this->flash = "Month-{$month->month_number} summary submitted to Company Supervisor for acknowledgement!";
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render(): View
    {
        $placement = auth('web')->user()->studentProfile?->placements()
            ->with(['logbookMonths' => fn ($q) => $q->withCount('entries')])
            ->latest()
            ->first();

        $selectedMonth = $placement?->logbookMonths->firstWhere('id', $this->selectedMonthId);

        return view('livewire.student.monthly-summary-manager', [
            'placement' => $placement,
            'months' => $placement?->logbookMonths ?? collect(),
            'selectedMonth' => $selectedMonth,
        ]);
    }
}
