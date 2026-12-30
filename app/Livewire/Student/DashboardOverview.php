<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Enums\ApplicationStatus;
use App\Models\StudentProfile;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class DashboardOverview extends Component
{
    public string $careerInterests = '';

    public ?string $profileFlash = null;

    public function mount(): void
    {
        $student = auth('web')->user()->studentProfile()->firstOrFail();
        $this->careerInterests = (string) ($student->career_interests ?? '');
    }

    public function saveCareerInterests(): void
    {
        $this->reset('profileFlash');

        $this->validate([
            'careerInterests' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = auth('web')->user()->studentProfile()->firstOrFail();
        $value = trim($this->careerInterests);

        $student->forceFill([
            'career_interests' => $value !== '' ? $value : null,
        ])->save();

        $this->profileFlash = 'Career interests updated. Your smart recommendations will reflect this.';
    }

    public function render(): View
    {
        /** @var StudentProfile $student */
        $student = auth('web')->user()->studentProfile()
            ->with(['programme.institute', 'semester', 'applications.company', 'placements.company'])
            ->firstOrFail();

        $activeApps = $student->applications
            ->where('semester_id', $student->semester_id)
            ->filter(fn ($a) => $a->status->isActive())
            ->count();

        $offeredApps = $student->applications
            ->where('semester_id', $student->semester_id)
            ->where('status', ApplicationStatus::Offered)
            ->count();

        $placement = $student->placements->where('semester_id', $student->semester_id)->first();

        return view('livewire.student.dashboard-overview', [
            'student' => $student,
            'activeApps' => $activeApps,
            'offeredApps' => $offeredApps,
            'placement' => $placement,
            'eligible' => $student->isEligibleForApplication(),
        ]);
    }
}
