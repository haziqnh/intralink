<?php

declare(strict_types=1);

use App\Actions\Appeals\DecideAppealAction;
use App\Actions\Appeals\SubmitAppealAction;
use App\Actions\Evaluations\RecalculateFinalMarkAction;
use App\Enums\AppealStatus;
use App\Enums\AppealType;
use App\Enums\DocumentCategory;
use App\Enums\PlacementStatus;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Placement;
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

it('submits an appeal with encrypted supporting PDF and auto-applies eligibility override on INTRA approval', function () {
    $chong = StudentProfile::where('student_id_no', 'UTN202300103')->firstOrFail();
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $pdf = UploadedFile::fake()->createWithContent('medical-letter.pdf', "%PDF-1.4\n1 0 obj << >> endobj\nMedical Support Letter\n%%EOF");

    $appeal = app(SubmitAppealAction::class)->execute(
        student: $chong,
        type: AppealType::IneligibilityOverride,
        reason: 'Requesting medical absence exemption based on attached clinic letter.',
        supportingDoc: $pdf,
    );

    expect($appeal->supporting_document_id)->not->toBeNull();
    $doc = Document::findOrFail($appeal->supporting_document_id);
    $rawCipher = Storage::disk('private')->get($doc->storage_path);
    expect($rawCipher)->not->toContain('%PDF-1.4');

    $decided = app(DecideAppealAction::class)->execute($appeal, $admin, AppealStatus::Approved, 'Medical proof verified by Unit INTRA.');

    expect($decided->status)->toBe(AppealStatus::Approved)
        ->and($decided->auto_override_applied)->toBeTrue()
        ->and($chong->refresh()->eligibility_override)->toBeTrue()
        ->and(AuditLog::where('event_type', 'appeal.approved')->where('subject_id', $appeal->id)->exists())->toBeTrue();
});

it('versions encrypted Industrial Report PDFs and restricts download to owner, assigned USV, and INTRA only', function () {
    $aiman = StudentProfile::where('student_id_no', 'UTN202300101')->firstOrFail();
    $nurul = StudentProfile::where('student_id_no', 'UTN202300102')->firstOrFail();
    $usvRazak = User::where('email', 'usv.razak@utn.test')->firstOrFail();
    $otherUsv = User::where('email', 'usv.meiling@utn.test')->firstOrFail();
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $chrNadia = User::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();

    $placement = Placement::where('student_profile_id', $aiman->id)->firstOrFail();
    $docs = app(EncryptedDocumentService::class);

    $pdfV1 = UploadedFile::fake()->createWithContent('report-v1.pdf', "%PDF-1.4\nDraft Version 1\n%%EOF");
    $v1 = $docs->storeUploadedFile($pdfV1, $aiman->user_id, Placement::class, $placement->id, DocumentCategory::IndustrialReport, 1);

    $v1->forceFill(['is_current' => false])->save();
    $pdfV2 = UploadedFile::fake()->createWithContent('report-v2.pdf', "%PDF-1.4\nFinal Version 2\n%%EOF");
    $v2 = $docs->storeUploadedFile($pdfV2, $aiman->user_id, Placement::class, $placement->id, DocumentCategory::IndustrialReport, 2);

    expect($v1->refresh()->is_current)->toBeFalse()
        ->and($v2->refresh()->is_current)->toBeTrue();

    // Authorized: Owner [S], assigned [USV], [INTRA]
    $this->actingAs($aiman->user, 'web')->get(route('documents.download', $v2))->assertOk();
    $this->actingAs($usvRazak, 'web')->get(route('documents.download', $v2))->assertOk();
    $this->actingAs($admin, 'web')->get(route('documents.download', $v2))->assertOk();

    // Forbidden: Foreign [S], unassigned [USV], external [CHR]
    $this->actingAs($nurul->user, 'web')->get(route('documents.download', $v2))->assertForbidden();
    if ($otherUsv) {
        $this->actingAs($otherUsv, 'web')->get(route('documents.download', $v2))->assertForbidden();
    }
    $this->actingAs($chrNadia, 'external')->get(route('documents.download', $v2))->assertForbidden();
});

it('hides CSV scores and remarks from student until GRADED and displays full presentation + weighted final grade once GRADED', function () {
    $aiman = StudentProfile::where('student_id_no', 'UTN202300101')->firstOrFail();
    $usv = User::where('email', 'usv.razak@utn.test')->firstOrFail();
    $placement = Placement::where('student_profile_id', $aiman->id)->firstOrFail();

    // Before GRADED -> presentation visible, CSV score (87.00) & remark strictly hidden
    $this->actingAs($aiman->user, 'web')
        ->get('/student/presentation')
        ->assertOk()
        ->assertSee('Block A Seminar Room 3')
        ->assertSee('hidden until placement is GRADED.')
        ->assertDontSee('87.00')
        ->assertDontSee('solid Laravel fundamentals');

    // Grade placement
    $placement->forceFill([
        'usv_report_mark' => 84,
        'usv_logbook_mark' => 88,
        'usv_presentation_mark' => 90,
    ])->save();
    app(RecalculateFinalMarkAction::class)->execute($placement->refresh(), $usv, markGraded: true);

    expect($placement->refresh()->status)->toBe(PlacementStatus::Graded);

    // After GRADED -> scores, remarks, and final mark/grade visible
    $this->actingAs($aiman->user, 'web')
        ->get('/student/presentation')
        ->assertOk()
        ->assertSee('87.00')
        ->assertSee('solid Laravel fundamentals')
        ->assertSee((string) $placement->final_mark)
        ->assertSee($placement->final_grade);
});

it('blocks Demo Switcher when APP_ENV is production or toggle is disabled', function () {
    config(['intralink.demo_switcher' => false]);
    $this->withSession(['_token' => 'test-csrf'])
        ->post('/demo/switch/student_aiman', ['_token' => 'test-csrf'])
        ->assertNotFound();

    config(['intralink.demo_switcher' => true]);
    app()->detectEnvironment(fn () => 'production');
    $this->withSession(['_token' => 'test-csrf'])
        ->post('/demo/switch/student_aiman', ['_token' => 'test-csrf'])
        ->assertNotFound();
    app()->detectEnvironment(fn () => 'testing');
});
