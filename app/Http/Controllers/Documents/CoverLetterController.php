<?php

declare(strict_types=1);

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\Audit\HashChainedAuditService;
use App\Services\Documents\CoverLetterPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CoverLetterController extends Controller
{
    public function download(
        Application $application,
        CoverLetterPdfService $pdfService,
        HashChainedAuditService $audit
    ): Response {
        Gate::authorize('downloadCoverLetter', $application);

        $bytes = $pdfService->streamBytes($application);
        $filename = 'CoverLetter_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $application->reference_no).'.pdf';

        $audit->record(
            eventType: 'document.downloaded',
            subjectType: 'Application',
            subjectId: $application->id,
            after: [
                'category' => 'COVER_LETTER',
                'reference_no' => $application->reference_no,
                'filename' => $filename,
            ],
        );

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        ]);
    }
}
