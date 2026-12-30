<?php

declare(strict_types=1);

use App\Actions\Evaluations\DecideEvaluationAmendmentAction;
use App\Actions\Evaluations\RecalculateFinalMarkAction;
use App\Actions\Evaluations\RequestEvaluationAmendmentAction;
use App\Actions\Evaluations\SubmitEvaluationAction;
use App\Actions\Logbook\AcknowledgeMonthlySummaryAction;
use App\Actions\ZeroTrust\IssueStepUpOtpAction;
use App\Actions\ZeroTrust\VerifyStepUpOtpAction;
use App\Enums\AmendmentStatus;
use App\Enums\EvaluationStatus;
use App\Enums\EvaluationType;
use App\Enums\ExternalTokenStatus;
use App\Enums\LogbookMonthStatus;
use App\Enums\OtpPurpose;
use App\Enums\PlacementStatus;
use App\Mail\ExternalOtpMail;
use App\Models\AuditLog;
use App\Models\CompanyContact;
use App\Models\Evaluation;
use App\Models\EvaluationRubric;
use App\Models\ExternalAccessToken;
use App\Models\ExternalSession;
use App\Models\LogbookEntry;
use App\Models\LogbookMonth;
use App\Models\Placement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
    $this->seed(DatabaseSeeder::class);
});

function createActiveExternalSessionForCsv(User $csvUser, CompanyContact $csvContact): ExternalSession
{
    $token = ExternalAccessToken::query()->create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $csvUser->id,
        'company_id' => $csvContact->company_id,
        'contact_id' => $csvContact->id,
        'role_scope' => 'company_supervisor',
        'action_scope' => 'EVALUATION',
        'token_hash' => hash('sha256', 'eval-test-token-'.Str::random(16)),
        'status' => ExternalTokenStatus::Consumed,
        'expires_at' => now()->addMinutes(15),
        'consumed_at' => now(),
    ]);

    return ExternalSession::query()->create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $csvUser->id,
        'company_id' => $csvContact->company_id,
        'contact_id' => $csvContact->id,
        'external_access_token_id' => $token->id,
        'laravel_session_id' => 'sess-'.Str::random(12),
        'device_cookie_hash' => hash('sha256', 'dev-'.Str::random(8)),
        'ua_hash' => hash('sha256', 'Pest/Test'),
        'last_ip' => '127.0.0.1',
        'last_activity_at' => now(),
        'idle_expires_at' => now()->addMinutes(30),
        'absolute_expires_at' => now()->addHours(4),
    ]);
}

function verifyFreshStepUp(ExternalSession $session, OtpPurpose $purpose): ExternalSession
{
    $challenge = app(IssueStepUpOtpAction::class)->execute($session, $purpose);

    $mail = Mail::sent(ExternalOtpMail::class)
        ->filter(fn (ExternalOtpMail $m): bool => $m->purpose === $purpose)
        ->last();

    expect($mail)->not->toBeNull();

    return app(VerifyStepUpOtpAction::class)->execute($session, $challenge, $mail->code);
}

it('acknowledges a pending monthly summary and permanently locks all daily entries', function () {
    $csvUser = User::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();
    $placement = Placement::firstOrFail();
    $month2 = LogbookMonth::where('placement_id', $placement->id)->where('month_number', 2)->firstOrFail();

    $month2->forceFill([
        'title' => 'Automated Testing & Webhooks',
        'student_remarks' => 'Completed Month-2 sprint work.',
        'status' => LogbookMonthStatus::PendingReview,
        'submitted_at' => now(),
    ])->save();

    $acknowledged = app(AcknowledgeMonthlySummaryAction::class)->execute(
        $month2,
        $csvUser,
        'Solid test coverage and reliable delivery.'
    );

    expect($acknowledged->status)->toBe(LogbookMonthStatus::AcknowledgedLocked)
        ->and($acknowledged->csv_acknowledged_by)->toBe($csvUser->id)
        ->and(LogbookEntry::where('logbook_month_id', $month2->id)->where('is_locked', false)->count())->toBe(0)
        ->and(AuditLog::where('event_type', 'logbook_month.acknowledged_locked')->where('subject_id', $month2->id)->exists())->toBeTrue();
});

it('gates Eval 2 submission with fresh Step-Up OTP, locks immediately, and records audit trail', function () {
    $csvContact = CompanyContact::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();
    $csvUser = User::findOrFail($csvContact->user_id);
    $session = createActiveExternalSessionForCsv($csvUser, $csvContact);

    $placement = Placement::firstOrFail();
    $eval2 = Evaluation::where('placement_id', $placement->id)->where('eval_type', EvaluationType::Eval2->value)->firstOrFail();
    $rubrics = EvaluationRubric::where('eval_type', EvaluationType::Eval2->value)->where('is_active', true)->get();

    $scores = [];
    foreach ($rubrics as $rubric) {
        $scores[$rubric->id] = ['score' => 4];
    }

    // Without Step-Up OTP -> blocked
    expect(fn () => app(SubmitEvaluationAction::class)->execute(
        $eval2, $csvUser, $session, $scores, 'Strong performance.', 'Lead a design session.'
    ))->toThrow(DomainException::class, 'STEP_UP_EVALUATION');

    // With fresh Step-Up OTP -> succeeds and locks immediately
    $session = verifyFreshStepUp($session, OtpPurpose::StepUpEvaluation);
    $submitted = app(SubmitEvaluationAction::class)->execute(
        $eval2, $csvUser, $session, $scores, 'Strong performance.', 'Lead a design session.'
    );

    expect($submitted->status)->toBe(EvaluationStatus::SubmittedLocked)
        ->and((float) $submitted->total_score)->toBe(80.00)
        ->and($submitted->last_step_up_challenge_id)->not->toBeNull()
        ->and($session->refresh()->step_up_purpose)->toBeNull()
        ->and(AuditLog::where('event_type', 'evaluation.submitted')->where('subject_id', $eval2->id)->exists())->toBeTrue();

    // Direct re-submit while locked -> blocked
    $session = verifyFreshStepUp($session, OtpPurpose::StepUpEvaluation);
    expect(fn () => app(SubmitEvaluationAction::class)->execute(
        $submitted->refresh(), $csvUser, $session, $scores, 'Tamper attempt.', 'Tamper.'
    ))->toThrow(DomainException::class, 'locked');
});

it('runs full amendment request, INTRA 24h unlock, auto-relock expiry, and resubmit recalculation', function () {
    $csvContact = CompanyContact::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();
    $csvUser = User::findOrFail($csvContact->user_id);
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $usv = User::where('email', 'usv.razak@utn.test')->firstOrFail();
    $session = createActiveExternalSessionForCsv($csvUser, $csvContact);

    $placement = Placement::firstOrFail();
    $eval1 = Evaluation::where('placement_id', $placement->id)->where('eval_type', EvaluationType::Eval1->value)->firstOrFail();
    $eval2 = Evaluation::where('placement_id', $placement->id)->where('eval_type', EvaluationType::Eval2->value)->firstOrFail();

    // Submit Eval 2 & grade placement first so we can verify auto-recalculation after Eval 1 amendment
    $e2Scores = EvaluationRubric::where('eval_type', EvaluationType::Eval2->value)->where('is_active', true)
        ->pluck('id')->mapWithKeys(fn ($id) => [$id => ['score' => 4]])->all();
    $session = verifyFreshStepUp($session, OtpPurpose::StepUpEvaluation);
    app(SubmitEvaluationAction::class)->execute($eval2, $csvUser, $session, $e2Scores, 'Good growth.', 'Keep documenting.');

    $placement->forceFill([
        'usv_report_mark' => 85,
        'usv_logbook_mark' => 90,
        'usv_presentation_mark' => 88,
    ])->save();
    $graded = app(RecalculateFinalMarkAction::class)->execute($placement->refresh(), $usv, markGraded: true);
    // 20%*87 + 30%*80 + 25%*85 + 15%*90 + 10%*88 = 17.4 + 24.0 + 21.25 + 13.5 + 8.8 = 84.95
    expect((float) $graded->final_mark)->toBe(84.95)
        ->and($graded->final_grade)->toBe('A');

    // Amendment reason < 20 chars -> rejected
    $session = verifyFreshStepUp($session, OtpPurpose::StepUpAmendment);
    expect(fn () => app(RequestEvaluationAmendmentAction::class)->execute($eval1, $csvUser, $session, 'Too short'))
        ->toThrow(InvalidArgumentException::class, '20 characters');

    // Valid amendment request -> PENDING
    $req = app(RequestEvaluationAmendmentAction::class)->execute(
        $eval1, $csvUser, $session, 'Correction needed after verifying Sprint 2 code review evidence.'
    );
    expect($req->status)->toBe(AmendmentStatus::Pending)
        ->and($eval1->refresh()->status)->toBe(EvaluationStatus::AmendmentRequested)
        ->and($req->snapshot_before['items'])->not->toBeEmpty();

    // INTRA approves -> 24h unlock
    app(DecideEvaluationAmendmentAction::class)->execute($req, $admin, AmendmentStatus::Approved, 'Verified supporting evidence.');
    expect($eval1->refresh()->status)->toBe(EvaluationStatus::UnlockedForRevision)
        ->and($eval1->unlocked_until)->not->toBeNull();

    // Resubmit Eval 1 with higher score (all 5/5 = 100.00) -> RESUBMITTED_LOCKED & final mark recalculated!
    $e1Scores = EvaluationRubric::where('eval_type', EvaluationType::Eval1->value)->where('is_active', true)
        ->pluck('id')->mapWithKeys(fn ($id) => [$id => ['score' => 5]])->all();
    $session = verifyFreshStepUp($session, OtpPurpose::StepUpEvaluation);
    $resubmitted = app(SubmitEvaluationAction::class)->execute(
        $eval1->refresh(), $csvUser, $session, $e1Scores, 'Revised after Sprint 2 review.', 'Continue mentoring juniors.'
    );

    // New final mark: 20%*100 + 30%*80 + 25%*85 + 15%*90 + 10%*88 = 20.0 + 24.0 + 21.25 + 13.5 + 8.8 = 87.55
    expect($resubmitted->status)->toBe(EvaluationStatus::ResubmittedLocked)
        ->and($resubmitted->revision_count)->toBe(1)
        ->and((float) $resubmitted->total_score)->toBe(100.00)
        ->and((float) $placement->refresh()->final_mark)->toBe(87.55)
        ->and($req->refresh()->status)->toBe(AmendmentStatus::Completed)
        ->and($req->snapshot_after['total_score'])->toEqual(100.0)
        ->and(AuditLog::where('event_type', 'evaluation.resubmitted_after_amendment')->exists())->toBeTrue();

    // Auto-relock expired unlock window command test
    $resubmitted->forceFill([
        'status' => EvaluationStatus::UnlockedForRevision,
        'unlocked_until' => now()->subMinute(),
    ])->save();
    $req->forceFill(['status' => AmendmentStatus::Approved])->save();

    $this->artisan('intralink:relock-expired-evaluations')->assertSuccessful();

    expect($resubmitted->refresh()->status)->toBe(EvaluationStatus::ResubmittedLocked)
        ->and($resubmitted->unlocked_until)->toBeNull()
        ->and($req->refresh()->status)->toBe(AmendmentStatus::Expired);
});
