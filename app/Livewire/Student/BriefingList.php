<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Briefings\RecordBriefingAttendanceAction;
use App\Models\BriefingSession;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class BriefingList extends Component
{
    public ?int $confirmingSessionId = null;

    public ?string $message = null;

    public function promptTimeIn(int $sessionId): void
    {
        $this->confirmingSessionId = $sessionId;
    }

    public function confirmTimeIn(RecordBriefingAttendanceAction $action): void
    {
        if (! $this->confirmingSessionId) {
            return;
        }

        $student = auth('web')->user()->studentProfile()->firstOrFail();
        $session = BriefingSession::query()->where('is_active', true)->findOrFail($this->confirmingSessionId);

        $action->execute($session, $student, request()->ip());

        $this->confirmingSessionId = null;
        $this->message = "Attendance recorded as ATTEND for {$session->event_name}.";
    }

    public function render(): View
    {
        $student = auth('web')->user()->studentProfile()->with('briefingAttendances')->firstOrFail();
        $sessions = BriefingSession::query()
            ->where('semester_id', $student->semester_id)
            ->orderBy('scheduled_at')
            ->get();

        $attendedIds = $student->briefingAttendances->pluck('briefing_session_id')->all();

        return view('livewire.student.briefing-list', [
            'student' => $student,
            'sessions' => $sessions,
            'attendedIds' => $attendedIds,
        ]);
    }
}
