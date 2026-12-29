<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Appeals\SubmitAppealAction;
use App\Enums\AppealType;
use App\Models\Appeal;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class AppealsManager extends Component
{
    use WithFileUploads;

    public string $appeal_type = 'INELIGIBILITY_OVERRIDE';

    public string $reason = '';

    public mixed $supportingFile = null;

    public ?string $flash = null;

    public ?string $error = null;

    public function submit(SubmitAppealAction $action): void
    {
        $this->reset(['flash', 'error']);

        $this->validate([
            'appeal_type' => ['required', 'in:INELIGIBILITY_OVERRIDE,LATE_APPLICATION,COMPANY_CHANGE,PLACEMENT_ISSUE,OTHER'],
            'reason' => ['required', 'string', 'min:15', 'max:2000'],
            'supportingFile' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ]);

        try {
            $student = auth('web')->user()->studentProfile()->firstOrFail();
            $placementId = $student->placements()->latest()->value('id');

            $action->execute(
                student: $student,
                type: AppealType::from($this->appeal_type),
                reason: $this->reason,
                placementId: $placementId,
                supportingDoc: $this->supportingFile,
            );

            $this->reset(['reason', 'supportingFile']);
            $this->flash = 'Appeal submitted to Unit INTRA for review (supporting document encrypted at rest if attached).';
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render(): View
    {
        $student = auth('web')->user()->studentProfile()->firstOrFail();
        $appeals = Appeal::query()
            ->where('student_profile_id', $student->id)
            ->with('supportingDocument')
            ->latest()
            ->get();

        return view('livewire.student.appeals-manager', [
            'appeals' => $appeals,
        ]);
    }
}
