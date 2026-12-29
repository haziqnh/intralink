<?php

declare(strict_types=1);

use App\Enums\DocumentCategory;
use App\Models\AuditLog;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Documents\EncryptedDocumentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('private');
    $this->seed(DatabaseSeeder::class);
});

it('encrypts multi-chunk PDFs with AES-256-GCM, detects 1-byte tamper, and rejects spoofed PHP uploads', function () {
    $aiman = User::where('email', 'aiman.hakim@student.utn.test')->firstOrFail();
    $otherStudent = User::where('email', 'nurul.izzah@student.utn.test')->firstOrFail();
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $service = app(EncryptedDocumentService::class);

    // > 140 KB payload forces 3 distinct 64 KB chunks with derived nonces + AAD
    $rawPdf = "%PDF-1.4\n".str_repeat('INTRALINK-SECURE-DATA-BLOCK-', 5500)."\n%%EOF";

    $doc = $service->storeRawBytes(
        plaintext: $rawPdf,
        originalFilename: 'proof_report_duty.pdf',
        mimeType: 'application/pdf',
        ownerUserId: $aiman->id,
        documentableType: StudentProfile::class,
        documentableId: $aiman->studentProfile->id,
        category: DocumentCategory::ReportDutyProof,
    );

    // Stored bytes MUST NOT contain raw %PDF- magic header or plaintext payload
    $diskBytes = (string) Storage::disk('private')->get($doc->storage_path);
    expect($doc->is_encrypted)->toBeTrue()
        ->and($doc->encryption_algo)->toBe('AES-256-GCM')
        ->and(str_starts_with($diskBytes, '%PDF-'))->toBeFalse()
        ->and($diskBytes)->not->toContain('INTRALINK-SECURE-DATA-BLOCK-');

    // Authorized owner downloads cleanly with security headers + audit event
    $resp = $this->actingAs($aiman, 'web')->get(route('documents.download', $doc));
    $resp->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($resp->streamedContent())->toBe($rawPdf);
    expect(AuditLog::where('event_type', 'document.downloaded')->where('subject_id', $doc->id)->exists())->toBeTrue();

    // Admin authorized
    $this->actingAs($admin, 'web')->get(route('documents.download', $doc))->assertOk();

    // Foreign student BLOCKED with HTTP 403
    $this->actingAs($otherStudent, 'web')->get(route('documents.download', $doc))->assertForbidden();

    // Corrupting 1 byte of ciphertext MUST fail GCM authentication tag verification
    $corrupted = $diskBytes;
    $corrupted[strlen($corrupted) - 5] = chr(ord($corrupted[strlen($corrupted) - 5]) ^ 0xFF);
    Storage::disk('private')->put($doc->storage_path, $corrupted);
    expect(fn () => $service->decryptToString($doc))->toThrow(RuntimeException::class, 'GCM authentication tag');

    // MIME spoofed PHP disguised as .pdf rejected
    $spoofed = UploadedFile::fake()->createWithContent('evil.pdf', "<?php echo 'pwn'; ?>");
    expect(fn () => $service->storeUploadedFile(
        $spoofed,
        $aiman->id,
        StudentProfile::class,
        $aiman->studentProfile->id,
        DocumentCategory::ReportDutyProof
    ))->toThrow(InvalidArgumentException::class);
});
