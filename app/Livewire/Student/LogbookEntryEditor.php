<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Logbook\SaveDailyEntryAction;
use App\Models\LogbookEntry;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Throwable;

class LogbookEntryEditor extends Component
{
    public ?int $selectedMonthId = null;

    public string $entry_date = '';

    public string $title = '';

    public string $task_description = '';

    public string $activities_produced = '';

    public string $comments_conclusion = '';

    public ?string $flash = null;

    public ?string $error = null;

    public function mount(): void
    {
        $placement = auth('web')->user()->studentProfile?->placements()->with('logbookMonths')->latest()->first();
        $this->selectedMonthId = $placement?->logbookMonths->first()?->id;
        $this->entry_date = now()->toDateString();
    }

    public function save(SaveDailyEntryAction $action): void
    {
        $this->reset(['flash', 'error']);

        $data = $this->validate([
            'entry_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:180'],
            'task_description' => ['required', 'string', 'min:10'],
            'activities_produced' => ['required', 'string', 'min:10'],
            'comments_conclusion' => ['required', 'string', 'min:10'],
        ]);

        try {
            $placement = auth('web')->user()->studentProfile()->firstOrFail()->placements()->latest()->firstOrFail();
            $action->execute($placement, $data);
            $this->reset(['title', 'task_description', 'activities_produced', 'comments_conclusion']);
            $this->flash = 'Daily E-Logbook entry saved.';
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render(): View
    {
        $placement = auth('web')->user()->studentProfile?->placements()
            ->with(['logbookMonths' => fn ($q) => $q->with('entries')])
            ->latest()
            ->first();

        $selectedMonth = $placement?->logbookMonths->firstWhere('id', $this->selectedMonthId)
            ?? $placement?->logbookMonths->first();

        return view('livewire.student.logbook-entry-editor', [
            'placement' => $placement,
            'months' => $placement?->logbookMonths ?? collect(),
            'selectedMonth' => $selectedMonth,
            'entries' => $selectedMonth?->entries ?? collect(),
        ]);
    }
}
