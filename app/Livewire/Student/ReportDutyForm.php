<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Placements\SubmitStudentReportDutyAction;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ReportDutyForm extends Component
{
    public string $student_practical_address = '';

    public string $student_state = 'Selangor';

    public string $student_city = '';

    public string $student_postcode = '';

    public string $student_contact_no = '';

    public string $student_report_duty_date = '';

    public ?string $flash = null;

    public function mount(): void
    {
        $placement = auth('web')->user()->studentProfile?->placements()->with('reportDuty')->latest()->first();
        if ($placement?->reportDuty) {
            $duty = $placement->reportDuty;
            $this->student_practical_address = (string) ($duty->student_practical_address ?? '');
            $this->student_state = (string) ($duty->student_state ?? 'Selangor');
            $this->student_city = (string) ($duty->student_city ?? '');
            $this->student_postcode = (string) ($duty->student_postcode ?? '');
            $this->student_contact_no = (string) ($duty->student_contact_no ?? '');
            $this->student_report_duty_date = $duty->student_report_duty_date?->toDateString() ?? now()->toDateString();
        }
    }

    public function submit(SubmitStudentReportDutyAction $action): void
    {
        $data = $this->validate([
            'student_practical_address' => ['required', 'string', 'max:255'],
            'student_state' => ['required', 'string', 'max:60'],
            'student_city' => ['required', 'string', 'max:100'],
            'student_postcode' => ['required', 'string', 'max:10'],
            'student_contact_no' => ['required', 'string', 'max:30'],
            'student_report_duty_date' => ['required', 'date'],
        ]);

        $placement = auth('web')->user()->studentProfile()->firstOrFail()->placements()->latest()->firstOrFail();
        $action->execute($placement, $data);
        $this->flash = 'Student Report Duty submitted! Placement activates once Company HR confirms and links a verified Company Supervisor.';
    }

    public function render(): View
    {
        $placement = auth('web')->user()->studentProfile?->placements()->with(['company', 'reportDuty', 'csvContact'])->latest()->first();

        return view('livewire.student.report-duty-form', [
            'placement' => $placement,
        ]);
    }
}
