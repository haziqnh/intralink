<?php

declare(strict_types=1);

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\Audit\HashChainedAuditService;
use App\Services\Documents\EncryptedDocumentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    public function download(
        Document $document,
        EncryptedDocumentService $encryptedDocuments,
        HashChainedAuditService $audit
    ): StreamedResponse {
        $user = Auth::guard('external')->user() ?? Auth::guard('web')->user();
        abort_if($user === null, 401);

        Gate::forUser($user)->authorize('download', $document);

        $audit->record(
            eventType: 'document.downloaded',
            subjectType: 'Document',
            subjectId: $document->id,
            after: [
                'uuid' => $document->uuid,
                'category' => $document->category->value,
                'filename' => $document->original_filename,
            ],
            actor: $user,
        );

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $document->original_filename) ?: 'document.bin';

        return response()->stream(
            function () use ($encryptedDocuments, $document): void {
                $encryptedDocuments->streamDecrypted($document, function (string $chunk): void {
                    echo $chunk;
                });
            },
            200,
            [
                'Content-Type' => $document->mime_type,
                'Content-Disposition' => 'attachment; filename="'.$safeName.'"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
                'Pragma' => 'no-cache',
            ]
        );
    }
}
