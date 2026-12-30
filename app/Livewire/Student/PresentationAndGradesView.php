<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class PresentationAndGradesView extends Component
{
    public function render(): View
    {
        $placement = auth('web')->user()->studentProfile?->placements()
            ->with(['company', 'usv', 'presentation', 'evaluations'])
            ->latest()
            ->first();

        // Confirmed Decision #3: Hide CSV raw scores & qualitative remarks strictly until GRADED.
        $isGraded = $placement?->isGraded() ?? false;

        return view('livewire.student.presentation-and-grades-view', [
            'placement' => $placement,
            'isGraded' => $isGraded,
        ]);
    }
}
