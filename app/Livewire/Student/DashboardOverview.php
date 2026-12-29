<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Enums\ApplicationStatus;
use App\Models\StudentProfile;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class DashboardOverview extends Component
{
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
