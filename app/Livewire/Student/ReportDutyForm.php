<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Actions\Placements\SubmitStudentReportDutyAction;
use App\Enums\DocumentCategory;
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
            $placement = auth('web')->user()->studentProfile()->firstOrFail()->placements()->latest()->firstOrFail();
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
        $placement = auth('web')->user()->studentProfile?->placements()->with(['company', 'reportDuty.proofDocument', 'csvContact'])->latest()->first();

        return view('livewire.student.report-duty-form', [
            'placement' => $placement,
        ]);
    }
}
