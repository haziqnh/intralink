<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentCategory;
use App\Models\Application;
use App\Models\Document;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class CoverLetterPdfService
{
    public function __construct(
        private readonly EncryptedDocumentService $encryptedDocuments
    ) {}

    /**
     * Generates an ECITIE2-style generic UTN formal Cover Letter PDF encrypted
     * at rest with chunked AES-256-GCM on the private disk.
     * PDPA: Always prints masked NRIC (******-**-XXXX), never plaintext NRIC.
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
        $filename = 'CoverLetter_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $application->reference_no).'.pdf';

        $document = $this->encryptedDocuments->storeRawBytes(
            plaintext: $bytes,
            originalFilename: $filename,
            mimeType: 'application/pdf',
            ownerUserId: $application->studentProfile->user_id,
            documentableType: Application::class,
            documentableId: $application->id,
            category: DocumentCategory::CoverLetter,
            version: 1,
        );

        $application->forceFill(['cover_letter_document_id' => $document->id])->save();

        return $document;
    }

    public function streamBytes(Application $application): string
    {
        $doc = $application->coverLetterDocument;

        if (! $doc || ! Storage::disk('private')->exists($doc->storage_path)) {
            $doc = $this->generateAndAttach($application);
        }

        return $this->encryptedDocuments->decryptToString($doc);
    }
}
