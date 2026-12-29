<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentCategory;
use App\Models\Application;
use App\Models\Document;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CoverLetterPdfService
{
    /**
     * Generates an ECITIE2-style generic UTN formal Cover Letter PDF.
     * PDPA: Always prints masked NRIC (******-**-XXXX), never plaintext NRIC.
     * Note: Phase 2 layers chunked AES-256-GCM encryption onto private storage writes.
     */
    public function generateAndAttach(Application $application): Document
    {
        $application->loadMissing([
            'studentProfile.user',
            'studentProfile.programme.institute',
            'company',
            'contact',
            'semester',
            'opening',
        ]);

        $pdf = Pdf::loadView('pdf.cover-letter', [
            'application' => $application,
            'student' => $application->studentProfile,
            'user' => $application->studentProfile->user,
            'programme' => $application->studentProfile->programme,
            'company' => $application->company,
            'contact' => $application->contact,
            'semester' => $application->semester,
            'universityName' => config('intralink.university_name'),
            'shortCode' => config('intralink.university_short_code'),
            'unitName' => config('intralink.unit_name'),
            'maskedNric' => $application->studentProfile->masked_nric,
            'issuedDate' => now(config('intralink.display_timezone'))->format('d F Y'),
        ])->setPaper('a4');

        $bytes = $pdf->output();
        $uuid = (string) Str::uuid();
        $path = 'COVER_LETTER/'.now()->format('Y/m').'/'.$uuid.'.pdf';

        Storage::disk('private')->put($path, $bytes);

        $document = Document::query()->create([
            'uuid' => $uuid,
            'owner_user_id' => $application->studentProfile->user_id,
            'documentable_type' => Application::class,
            'documentable_id' => $application->id,
            'category' => DocumentCategory::CoverLetter,
            'version' => 1,
            'original_filename' => 'CoverLetter_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $application->reference_no).'.pdf',
            'storage_path' => $path,
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($bytes),
            'sha256_plaintext' => hash('sha256', $bytes),
            'encryption_algo' => 'NONE_PHASE1',
            'is_encrypted' => false,
            'is_current' => true,
        ]);

        $application->forceFill(['cover_letter_document_id' => $document->id])->save();

        return $document;
    }

    public function streamBytes(Application $application): string
    {
        $doc = $application->coverLetterDocument;

        if (! $doc || ! Storage::disk('private')->exists($doc->storage_path)) {
            $doc = $this->generateAndAttach($application);
        }

        return (string) Storage::disk('private')->get($doc->storage_path);
    }
}
