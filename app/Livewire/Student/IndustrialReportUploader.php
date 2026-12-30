<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Enums\DocumentCategory;
use App\Models\Document;
use App\Models\Placement;
use App\Services\Documents\EncryptedDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class IndustrialReportUploader extends Component
{
    use WithFileUploads;

    public mixed $reportPdf = null;

    public ?string $flash = null;

    public ?string $error = null;

    public function upload(EncryptedDocumentService $encryptedDocs): void
    {
        $this->reset(['flash', 'error']);

        $this->validate([
            'reportPdf' => ['required', 'file', 'mimes:pdf', 'max:15360'],
        ]);

        try {
            $student = auth('web')->user()->studentProfile()->with('semester')->firstOrFail();
            $placement = $student->placements()->latest()->firstOrFail();

            if ($student->semester->industrial_report_due_at?->isPast()) {
                $this->error = 'The Industrial Report upload deadline has passed. Submit an appeal to Unit INTRA if needed.';

                return;
            }

            DB::transaction(function () use ($encryptedDocs, $student, $placement): void {
                $latestVersion = (int) Document::query()
                    ->where('documentable_type', Placement::class)
                    ->where('documentable_id', $placement->id)
                    ->where('category', DocumentCategory::IndustrialReport->value)
                    ->max('version');

                Document::query()
                    ->where('documentable_type', Placement::class)
                    ->where('documentable_id', $placement->id)
                    ->where('category', DocumentCategory::IndustrialReport->value)
                    ->update(['is_current' => false]);

                $encryptedDocs->storeUploadedFile(
                    file: $this->reportPdf,
                    ownerUserId: $student->user_id,
                    documentableType: Placement::class,
                    documentableId: $placement->id,
                    category: DocumentCategory::IndustrialReport,
                    version: $latestVersion + 1,
                );
            });

            $this->reset('reportPdf');
            $this->flash = 'Industrial Report PDF encrypted (AES-256-GCM) and uploaded successfully!';
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render(): View
    {
        $student = auth('web')->user()->studentProfile()->with('semester')->firstOrFail();
        $placement = $student->placements()->latest()->first();

        $versions = $placement
            ? Document::query()
                ->where('documentable_type', Placement::class)
                ->where('documentable_id', $placement->id)
                ->where('category', DocumentCategory::IndustrialReport->value)
                ->orderByDesc('version')
                ->get()
            : collect();

        return view('livewire.student.industrial-report-uploader', [
            'student' => $student,
            'placement' => $placement,
            'versions' => $versions,
        ]);
    }
}
