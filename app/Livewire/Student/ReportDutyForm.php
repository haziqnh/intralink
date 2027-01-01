<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Placements\SubmitStudentReportDutyAction;
use App\Enums\DocumentCategory;
use App\Enums\PlacementStatus;
use App\Models\Placement;
use App\Models\ReportDuty;
use App\Services\Documents\EncryptedDocumentService;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class ReportDutyForm extends Component
{
    use WithFileUploads;

    public string $student_practical_address = '';

    public string $student_state = 'Selangor';

    public string $student_city = '';

    public string $student_postcode = '';

    public string $student_contact_no = '';

    public string $student_report_duty_date = '';

    public mixed $proofPdf = null;

    public ?string $flash = null;

    public ?string $error = null;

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

    public function submit(SubmitStudentReportDutyAction $action, EncryptedDocumentService $docs): void
    {
        $this->reset(['flash', 'error']);

        $placement = auth('web')->user()->studentProfile?->placements()->latest()->first();
        if (! $placement || ! $this->isEditable($placement)) {
            $this->error = $placement && $placement->status === PlacementStatus::Confirmed
                ? 'Report Duty opens once Unit INTRA assigns your University Supervisor [USV].'
                : 'Report Duty is locked and read-only after placement activation.';

            return;
        }

        $data = $this->validate([
            'student_practical_address' => ['required', 'string', 'max:255'],
            'student_state' => ['required', 'string', 'max:60'],
            'student_city' => ['required', 'string', 'max:100'],
            'student_postcode' => ['required', 'string', 'max:10'],
            'student_contact_no' => ['required', 'string', 'max:30'],
            'student_report_duty_date' => ['required', 'date'],
            'proofPdf' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        try {
            $duty = $placement->reportDuty()->firstOrCreate(['placement_id' => $placement->id]);
            $proofDocId = null;

            if ($this->proofPdf !== null) {
                $doc = $docs->storeUploadedFile(
                    file: $this->proofPdf,
                    ownerUserId: auth('web')->id(),
                    documentableType: ReportDuty::class,
                    documentableId: $duty->id,
                    category: DocumentCategory::ReportDutyProof,
                );
                $proofDocId = $doc->id;
            }

            $action->execute($placement, $data, $proofDocId);
            $this->reset('proofPdf');
            $this->flash = 'Student Report Duty submitted (proof PDF encrypted at rest with AES-256-GCM)!';
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render(): View
    {
        $placement = auth('web')->user()->studentProfile?->placements()
            ->with(['company', 'reportDuty.proofDocument', 'reportDuty.assignedCsvContact', 'csvContact'])
            ->latest()
            ->first();

        $isEditable = $placement !== null && $this->isEditable($placement);
        $isLocked = $placement !== null && in_array($placement->status, [
            PlacementStatus::IntraActive,
            PlacementStatus::Completed,
            PlacementStatus::Graded,
            PlacementStatus::Terminated,
        ], true);

        return view('livewire.student.report-duty-form', [
            'placement' => $placement,
            'isEditable' => $isEditable,
            'isLocked' => $isLocked,
        ]);
    }

    private function isEditable(Placement $placement): bool
    {
        return in_array($placement->status, [
            PlacementStatus::UsvAssigned,
            PlacementStatus::ReportDutyPartial,
        ], true);
    }
}
