<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Logbook\RefineLogbookEntryAction;
use App\Actions\Logbook\SaveDailyEntryAction;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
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

    // AI Logbook Copilot human-in-the-loop state (never auto-saves)
    public string $roughNotes = '';

    public string $keywords = '';

    public bool $showCopilotPreview = false;

    public string $aiTitle = '';

    public string $aiTaskDescription = '';

    public string $aiActivitiesProduced = '';

    public string $aiCommentsConclusion = '';

    public string $aiCoachingTip = '';

    public string $aiProviderUsed = '';

    public string $aiModelUsed = '';

    public bool $aiAssisted = false;

    /** @var array<string, mixed>|null */
    public ?array $aiMetadata = null;

    public ?string $flash = null;

    public ?string $error = null;

    public function mount(): void
    {
        $placement = auth('web')->user()->studentProfile?->placements()->with('logbookMonths')->latest()->first();
        $this->selectedMonthId = $placement?->logbookMonths->first()?->id;
        $this->entry_date = now()->toDateString();
    }

    public function refineWithCopilot(RefineLogbookEntryAction $copilot): void
    {
        $this->reset(['flash', 'error']);

        $key = 'ai-copilot:'.auth('web')->id();
        if (RateLimiter::tooManyAttempts($key, 15)) {
            $this->error = 'AI Copilot rate limit reached (15 requests/minute). Please wait a moment.';

            return;
        }
        RateLimiter::hit($key, 60);

        $this->validate([
            'roughNotes' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        try {
            $draft = $copilot->execute($this->roughNotes, $this->entry_date, $this->keywords);
            $this->aiTitle = $draft['suggested_title'];
            $this->aiTaskDescription = $draft['task_description'];
            $this->aiActivitiesProduced = $draft['activities_produced'];
            $this->aiCommentsConclusion = $draft['comments_conclusion'];
            $this->aiCoachingTip = $draft['coaching_tip'];
            $this->aiProviderUsed = $draft['provider'];
            $this->aiModelUsed = $draft['model'];
            $this->showCopilotPreview = true;
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function acceptCopilotDraft(bool $editedAfterAi = false): void
    {
        if (trim($this->title) === '' && trim($this->aiTitle) !== '') {
            $this->title = $this->aiTitle;
        }
        $this->task_description = $this->aiTaskDescription;
        $this->activities_produced = $this->aiActivitiesProduced;
        $this->comments_conclusion = $this->aiCommentsConclusion;
        $this->aiAssisted = true;
        $this->aiMetadata = [
            'provider' => $this->aiProviderUsed,
            'model' => $this->aiModelUsed,
            'accepted_at' => now()->utc()->toIso8601String(),
            'edited_after_ai' => $editedAfterAi,
        ];
        $this->showCopilotPreview = false;
        $this->flash = 'AI draft copied into form for your review — click "Save Daily Entry" to persist it.';
    }

    public function discardCopilotDraft(): void
    {
        $this->reset(['showCopilotPreview', 'aiTitle', 'aiTaskDescription', 'aiActivitiesProduced', 'aiCommentsConclusion', 'aiCoachingTip']);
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
            $data['ai_assisted'] = $this->aiAssisted;
            $entry = $action->execute($placement, $data);

            if ($this->aiAssisted && $this->aiMetadata !== null) {
                $entry->forceFill(['ai_metadata' => $this->aiMetadata])->save();
            }

            $this->reset(['title', 'task_description', 'activities_produced', 'comments_conclusion', 'roughNotes', 'keywords', 'aiAssisted', 'aiMetadata', 'showCopilotPreview']);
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
