<?php

declare(strict_types=1);

use App\Actions\Applications\AcceptStudentOfferAction;
use App\Actions\Audit\VerifyAuditChainAction;
use App\Actions\Companies\VerifyCompanyContactAction;
use App\Actions\Placements\ActivateIntraPlacementAction;
use App\Actions\Placements\AssignUsvAction;
use App\Actions\Placements\ConfirmPlacementAction;
use App\Actions\Placements\SubmitChrReportDutyAction;
use App\Actions\Placements\SubmitStudentReportDutyAction;
use App\Enums\ExternalTokenStatus;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Filament\Hr\Resources\CompanyPlacementResource\Pages\ManageCompanyPlacements;
use App\Livewire\Student\ReportDutyForm;
use App\Mail\ExternalMagicLinkMail;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\ExternalAccessToken;
use App\Models\ExternalSession;
use App\Models\Placement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
    Storage::fake('private');
    $this->seed(DatabaseSeeder::class);
});

/**
 * Helper: brings Nurul's offered application up to USV_ASSIGNED placement.
 */
function makeUsvAssignedPlacement(): Placement
{
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $usv = User::where('email', 'usv.razak@utn.test')->firstOrFail();
    $offeredApp = Application::where('reference_no', 'UTN/INTRA/2026-S2/0002')->firstOrFail();

    app(AcceptStudentOfferAction::class)->execute($offeredApp);
    $placement = app(ConfirmPlacementAction::class)->execute($offeredApp->refresh(), $admin);

    return app(AssignUsvAction::class)->execute($placement, $usv, $admin);
}

/**
 * Helper: authenticates an external [CHR] user with a valid device-bound ExternalSession.
 *
 * @return array{cookie: string, ua: string, session: ExternalSession}
 */
function createHrExternalSession(User $hrUser, CompanyContact $hrContact): array
{
    $deviceCookie = bin2hex(random_bytes(32));
    $ua = 'PestChrReportDutyAgent/1.0';

    $tok = ExternalAccessToken::create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $hrUser->id,
        'company_id' => $hrContact->company_id,
        'contact_id' => $hrContact->id,
        'role_scope' => UserRole::CompanyHr->value,
        'action_scope' => 'PORTAL_ACCESS',
        'token_hash' => hash('sha256', Str::random(40)),
        'status' => ExternalTokenStatus::Consumed,
        'expires_at' => now()->addMinutes(15),
        'consumed_at' => now(),
    ]);

    $extSession = ExternalSession::create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $hrUser->id,
        'company_id' => $hrContact->company_id,
        'contact_id' => $hrContact->id,
        'external_access_token_id' => $tok->id,
        'laravel_session_id' => 'chr-rd-'.Str::random(10),
        'device_cookie_hash' => hash('sha256', $deviceCookie),
        'ua_hash' => hash('sha256', strtolower($ua)),
        'last_ip' => '127.0.0.1',
        'idle_expires_at' => now()->addMinutes(30),
        'absolute_expires_at' => now()->addHours(4),
    ]);

    return ['cookie' => $deviceCookie, 'ua' => $ua, 'session' => $extSession];
}

it('lets [CHR] submit Report Duty via /hr/company-placements with an existing verified [CSV] and activates placement', function () {
    $placement = makeUsvAssignedPlacement();
    $nadia = User::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $nadiaContact = CompanyContact::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $danielContact = CompanyContact::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();

    $placement = app(SubmitStudentReportDutyAction::class)->execute($placement, [
        'student_practical_address' => 'Residensi Cyberjaya',
        'student_state' => 'Selangor',
        'student_city' => 'Cyberjaya',
        'student_postcode' => '63000',
        'student_contact_no' => '011-9999888',
        'student_report_duty_date' => now()->toDateString(),
    ]);
    expect($placement->status)->toBe(PlacementStatus::ReportDutyPartial);

    $ctx = createHrExternalSession($nadia, $nadiaContact);
    $this->withSession(['intralink_ext_session_uuid' => $ctx['session']->uuid])
        ->withCookie(config('intralink.security.device_cookie_name'), $ctx['cookie'])
        ->withHeader('User-Agent', $ctx['ua'])
        ->actingAs($nadia, 'external')
        ->get('/hr/company-placements')
        ->assertOk()
        ->assertSee('Awaiting HR')
        ->assertSee('Submit Report Duty');

    // Submit via Filament Livewire table action (with different actual site address)
    request()->cookies->set(config('intralink.security.device_cookie_name'), $ctx['cookie']);
    request()->headers->set('User-Agent', $ctx['ua']);
    session()->put('intralink_ext_session_uuid', $ctx['session']->uuid);
    Filament::setCurrentPanel(Filament::getPanel('hr'));

    Livewire::actingAs($nadia, 'external')
        ->test(ManageCompanyPlacements::class)
        ->callTableAction('submit_report_duty', $placement, data: [
            'chr_main_office_confirmed' => true,
            'chr_site_address_different' => true,
            'chr_actual_location_address' => 'Level 9, Menara Cloud',
            'chr_actual_city' => 'Kuala Lumpur',
            'chr_actual_state' => 'WP Kuala Lumpur',
            'chr_actual_postcode' => '50480',
            'chr_company_branch' => 'KL Engineering Hub',
            'csv_mode' => 'existing',
            'chr_assigned_csv_contact_id' => $danielContact->id,
        ])
        ->assertHasNoTableActionErrors();

    $placement->refresh();
    $duty = $placement->reportDuty;

    expect($placement->status)->toBe(PlacementStatus::IntraActive)
        ->and($placement->csv_contact_id)->toBe($danielContact->id)
        ->and($placement->logbookMonths()->count())->toBe(5)
        ->and($placement->evaluations()->count())->toBe(2)
        ->and($duty->chr_site_address_different)->toBeTrue()
        ->and($duty->chr_actual_city)->toBe('Kuala Lumpur')
        ->and($duty->chr_company_branch)->toBe('KL Engineering Hub')
        ->and($duty->chr_submitted_by)->toBe($nadia->id)
        ->and($duty->chr_submitted_at)->not->toBeNull();

    Mail::assertSent(ExternalMagicLinkMail::class, fn (ExternalMagicLinkMail $m) => $m->hasTo('daniel.csv@nusantaracloud.test'));

    expect(AuditLog::where('event_type', 'report_duty.student_submitted')->where('subject_id', $duty->id)->exists())->toBeTrue()
        ->and(AuditLog::where('event_type', 'report_duty.chr_submitted')->where('subject_id', $duty->id)->exists())->toBeTrue()
        ->and(AuditLog::where('event_type', 'placement.intra_activated')->where('subject_id', $placement->id)->exists())->toBeTrue()
        ->and(AuditLog::where('event_type', 'external_token.issued')->exists())->toBeTrue()
        ->and(app(VerifyAuditChainAction::class)->execute()->intact)->toBeTrue();
});

it('holds placement in REPORT_DUTY_PARTIAL for proposed new [CSV] and auto-activates when [INTRA] verifies', function () {
    $placement = makeUsvAssignedPlacement();
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $nadia = User::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $nadiaContact = CompanyContact::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();

    $placement = app(SubmitStudentReportDutyAction::class)->execute($placement, [
        'student_practical_address' => 'Residensi Cyberjaya',
        'student_state' => 'Selangor',
        'student_city' => 'Cyberjaya',
        'student_postcode' => '63000',
        'student_contact_no' => '011-9999888',
        'student_report_duty_date' => now()->toDateString(),
    ]);

    $ctx = createHrExternalSession($nadia, $nadiaContact);
    $this->withSession(['intralink_ext_session_uuid' => $ctx['session']->uuid])
        ->withCookie(config('intralink.security.device_cookie_name'), $ctx['cookie'])
        ->withHeader('User-Agent', $ctx['ua'])
        ->actingAs($nadia, 'external')
        ->get('/hr/company-placements')
        ->assertOk();

    request()->cookies->set(config('intralink.security.device_cookie_name'), $ctx['cookie']);
    request()->headers->set('User-Agent', $ctx['ua']);
    session()->put('intralink_ext_session_uuid', $ctx['session']->uuid);
    Filament::setCurrentPanel(Filament::getPanel('hr'));

    Livewire::actingAs($nadia, 'external')
        ->test(ManageCompanyPlacements::class)
        ->callTableAction('submit_report_duty', $placement, data: [
            'chr_main_office_confirmed' => true,
            'chr_site_address_different' => false,
            'chr_company_branch' => 'Cyberjaya HQ',
            'csv_mode' => 'new',
            'new_csv_name' => 'Farah Lead',
            'new_csv_job_title' => 'Tech Lead',
            'new_csv_phone' => '012-5550199',
            'new_csv_email' => 'farah.lead@nusantaracloud.test',
        ])
        ->assertHasNoTableActionErrors()
        ->assertSee('Awaiting INTRA CSV');

    $placement->refresh();
    $proposedCsv = CompanyContact::where('email', 'farah.lead@nusantaracloud.test')->firstOrFail();

    expect($placement->status)->toBe(PlacementStatus::ReportDutyPartial)
        ->and($placement->csv_contact_id)->toBeNull()
        ->and($proposedCsv->verification_status)->toBe(VerificationStatus::Pending)
        ->and($proposedCsv->is_active)->toBeFalse()
        ->and($proposedCsv->pic_role)->toBe('CSV')
        ->and($proposedCsv->source)->toBe('HR')
        ->and($proposedCsv->requires_intra_review)->toBeTrue();

    Mail::assertNotSent(ExternalMagicLinkMail::class);

    // [INTRA] verifies the pending [CSV] -> placement MUST auto-activate and email [CSV] magic link
    app(VerifyCompanyContactAction::class)->execute(
        $proposedCsv,
        $admin,
        VerificationStatus::Verified,
        'Verified corporate supervisor',
        UserRole::CompanySupervisor
    );

    $placement->refresh();
    $proposedCsv->refresh();

    expect($proposedCsv->is_active)->toBeTrue()
        ->and($proposedCsv->requires_intra_review)->toBeFalse()
        ->and($placement->status)->toBe(PlacementStatus::IntraActive)
        ->and($placement->csv_contact_id)->toBe($proposedCsv->id)
        ->and($placement->logbookMonths()->count())->toBe(5)
        ->and($placement->evaluations()->count())->toBe(2);

    Mail::assertSent(ExternalMagicLinkMail::class, fn (ExternalMagicLinkMail $m) => $m->hasTo('farah.lead@nusantaracloud.test'));
    expect(AuditLog::where('event_type', 'placement.intra_activated')->where('subject_id', $placement->id)->exists())->toBeTrue();
});

it('enforces validation, anti-spoofing, status guards, and tenant isolation on CHR Report Duty', function () {
    $placement = makeUsvAssignedPlacement();
    $nadia = User::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $danielContact = CompanyContact::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();
    $submit = app(SubmitChrReportDutyAction::class);

    // Missing actual site address when chr_site_address_different = true
    expect(fn () => $submit->execute($placement, $nadia, [
        'chr_main_office_confirmed' => true,
        'chr_site_address_different' => true,
        'chr_company_branch' => 'HQ',
    ], $danielContact))->toThrow(InvalidArgumentException::class, 'Actual site address is required');

    // Blocked internal/university email for proposed [CSV]
    expect(fn () => $submit->execute($placement, $nadia, [
        'chr_main_office_confirmed' => true,
        'chr_site_address_different' => false,
        'chr_company_branch' => 'HQ',
    ], null, [
        'name' => 'Fake Staff',
        'job_title' => 'Lead',
        'phone' => '012-1112222',
        'email' => 'intra.admin@utn.test',
    ]))->toThrow(DomainException::class, 'University/student email addresses cannot be used');

    // Duplicate existing verified contact email
    expect(fn () => $submit->execute($placement, $nadia, [
        'chr_main_office_confirmed' => true,
        'chr_site_address_different' => false,
        'chr_company_branch' => 'HQ',
    ], null, [
        'name' => 'Daniel Dup',
        'job_title' => 'Lead',
        'phone' => '012-1112222',
        'email' => 'daniel.csv@nusantaracloud.test',
    ]))->toThrow(DomainException::class, 'already exists');

    // Cross-company [CHR] authorization denied
    $otherHrContact = CompanyContact::where('company_id', '!=', $placement->company_id)
        ->where('is_active', true)
        ->where('verification_status', VerificationStatus::Verified->value)
        ->whereHas('user', fn ($q) => $q->role(UserRole::CompanyHr->value, 'external'))
        ->first();

    if ($otherHrContact && $otherHrContact->user) {
        expect(fn () => $submit->execute($placement, $otherHrContact->user, [
            'chr_main_office_confirmed' => true,
            'chr_site_address_different' => false,
            'chr_company_branch' => 'HQ',
        ], $danielContact))->toThrow(AuthorizationException::class);
    }

    // Status guard: CONFIRMED/COMPLETED/GRADED/TERMINATED must NOT be overwritten to REPORT_DUTY_PARTIAL
    $placement->forceFill(['status' => PlacementStatus::Confirmed])->save();
    expect(fn () => app(ActivateIntraPlacementAction::class)->tryActivate($placement->refresh(), $nadia))
        ->toThrow(DomainException::class, 'not eligible for Report Duty activation');
    expect($placement->refresh()->status)->toBe(PlacementStatus::Confirmed);

    // [CHR] submitting before student moves placement to REPORT_DUTY_PARTIAL (waiting for student)
    $placement->forceFill(['status' => PlacementStatus::UsvAssigned])->save();
    $updated = $submit->execute($placement->refresh(), $nadia, [
        'chr_main_office_confirmed' => true,
        'chr_site_address_different' => false,
        'chr_company_branch' => 'Cyberjaya HQ',
    ], $danielContact);
    expect($updated->status)->toBe(PlacementStatus::ReportDutyPartial);
    Mail::assertNotSent(ExternalMagicLinkMail::class);
});

it('locks student Report Duty form as read-only after INTRA_ACTIVE and blocks mutations', function () {
    $placement = makeUsvAssignedPlacement();
    $studentUser = $placement->studentProfile->user;
    $nadia = User::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $danielContact = CompanyContact::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();

    $placement = app(SubmitStudentReportDutyAction::class)->execute($placement, [
        'student_practical_address' => 'Residensi Cyberjaya',
        'student_state' => 'Selangor',
        'student_city' => 'Cyberjaya',
        'student_postcode' => '63000',
        'student_contact_no' => '011-9999888',
        'student_report_duty_date' => now()->toDateString(),
    ]);

    $placement = app(SubmitChrReportDutyAction::class)->execute($placement, $nadia, [
        'chr_main_office_confirmed' => true,
        'chr_site_address_different' => false,
        'chr_company_branch' => 'Cyberjaya HQ',
    ], $danielContact);

    expect($placement->status)->toBe(PlacementStatus::IntraActive);

    // HTTP page renders read-only banner, disabled inputs, and hides upload/submit button
    $this->actingAs($studentUser, 'web')
        ->get('/student/report-duty')
        ->assertOk()
        ->assertSee('Read-only:')
        ->assertSee('INTRA_ACTIVE')
        ->assertSee('Daniel')
        ->assertSee('disabled', false)
        ->assertDontSee('Submit Student Report Duty')
        ->assertDontSee('Update Student Report Duty')
        ->assertDontSee('type="file"', false);

    // Calling Livewire submit directly is blocked and preserves original data
    Livewire::actingAs($studentUser, 'web')
        ->test(ReportDutyForm::class)
        ->set('student_practical_address', 'Tampered Address')
        ->call('submit')
        ->assertSet('error', 'Report Duty is locked and read-only after placement activation.');

    expect($placement->reportDuty->refresh()->student_practical_address)->toBe('Residensi Cyberjaya');

    // Calling backend action directly also throws DomainException
    expect(fn () => app(SubmitStudentReportDutyAction::class)->execute($placement->refresh(), [
        'student_practical_address' => 'Tampered Address',
        'student_state' => 'Selangor',
        'student_city' => 'Cyberjaya',
        'student_postcode' => '63000',
        'student_contact_no' => '011-0000000',
        'student_report_duty_date' => now()->toDateString(),
    ]))->toThrow(DomainException::class, 'INTRA_ACTIVE');
});
