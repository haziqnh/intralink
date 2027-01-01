<?php

declare(strict_types=1);

use App\Actions\Applications\AcceptStudentOfferAction;
use App\Actions\Applications\RespondToApplicationAction;
use App\Actions\Applications\SubmitApplicationAction;
use App\Actions\Briefings\RecordBriefingAttendanceAction;
use App\Actions\Companies\VerifyCompanyContactAction;
use App\Actions\Logbook\SaveDailyEntryAction;
use App\Actions\Placements\AssignUsvAction;
use App\Actions\Placements\ConfirmPlacementAction;
use App\Actions\Placements\SubmitChrReportDutyAction;
use App\Actions\Placements\SubmitStudentReportDutyAction;
use App\Actions\Students\OverrideStudentEligibilityAction;
use App\Enums\ApplicationStatus;
use App\Enums\EvaluationType;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Exceptions\ImmutableRecordException;
use App\Models\AlumniPlacement;
use App\Models\Application;
use App\Models\BriefingSession;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\Evaluation;
use App\Models\InternshipOpening;
use App\Models\LogbookEntry;
use App\Models\Placement;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Documents\CoverLetterPdfService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
    Storage::fake('private');
    $this->seed(DatabaseSeeder::class);
});

it('seeds exact synthetic dataset with zero UniKL branding and excludes [CIL]', function () {
    expect(StudentProfile::count())->toBe(22)
        ->and(Company::count())->toBe(18)
        ->and(Company::where('verification_status', VerificationStatus::Verified->value)->count())->toBe(17)
        ->and(Company::where('verification_status', VerificationStatus::Verified->value)->doesntHave('openings')->count())->toBe(2)
        ->and(Company::where('verification_status', VerificationStatus::Pending->value)->count())->toBe(1)
        ->and(CompanyContact::where('verification_status', VerificationStatus::Pending->value)->count())->toBe(2) // 1 on Cahaya + 1 on Nusantara Cloud
        ->and(InternshipOpening::count())->toBe(27)
        ->and(AlumniPlacement::count())->toBe(48)
        ->and(Role::where('name', 'cil')->orWhere('name', 'chancellery')->exists())->toBeFalse();

    // Ensure no external user has a password stored
    expect(User::where('is_external', true)->whereNotNull('password')->count())->toBe(0);

    // Ensure branding is strictly generic
    $home = $this->get('/')->assertOk()->getContent();
    expect($home)->toContain('Universiti Teknologi Nusantara')
        ->and($home)->not->toContain('UniKL');
});

it('enforces strict role and guard isolation across all 4 Filament panels and Student portal', function () {
    $student = User::where('email', 'aiman.hakim@student.utn.test')->firstOrFail();
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $usv = User::where('email', 'usv.razak@utn.test')->firstOrFail();
    $hr = User::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $csv = User::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();

    // Unauthenticated redirects
    $this->get('/student/dashboard')->assertRedirect('/student/login');
    $this->get('/admin')->assertRedirect('/staff/login');
    $this->get('/usv')->assertRedirect('/staff/login');
    $this->get('/hr')->assertRedirect('/visitor');
    $this->get('/supervisor')->assertRedirect('/visitor');

    // Student blocked from all 4 Filament panels
    $this->actingAs($student, 'web');
    $this->get('/admin')->assertForbidden();
    $this->get('/usv')->assertForbidden();
    $this->get('/hr')->assertRedirect('/visitor');
    $this->get('/supervisor')->assertRedirect('/visitor');
    $this->get('/student/dashboard')->assertOk();

    // INTRA can access /admin only (not /usv, /hr, /supervisor, /student)
    $this->actingAs($admin, 'web');
    $this->get('/admin')->assertOk();
    $this->get('/usv')->assertForbidden();
    $this->get('/student/dashboard')->assertForbidden();

    // USV can access /usv only
    $this->actingAs($usv, 'web');
    $this->get('/usv')->assertOk();
    $this->get('/admin')->assertForbidden();

    // External [CHR] can access /hr only with valid device-bound Zero-Trust session; [CSV] /supervisor only
    $deviceCookie = bin2hex(random_bytes(32));
    $ua = 'PestZeroTrustTestAgent/1.0';
    $hrContact = CompanyContact::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $hrToken = \App\Models\ExternalAccessToken::create([
        'uuid' => (string) \Illuminate\Support\Str::uuid(),
        'user_id' => $hr->id,
        'company_id' => $hrContact->company_id,
        'contact_id' => $hrContact->id,
        'role_scope' => 'company_hr',
        'action_scope' => 'PORTAL_ACCESS',
        'token_hash' => hash('sha256', 'hr-test-tok'),
        'status' => \App\Enums\ExternalTokenStatus::Consumed,
        'expires_at' => now()->addMinutes(15),
        'consumed_at' => now(),
    ]);
    $hrExtSession = \App\Models\ExternalSession::create([
        'uuid' => (string) \Illuminate\Support\Str::uuid(),
        'user_id' => $hr->id,
        'company_id' => $hrContact->company_id,
        'contact_id' => $hrContact->id,
        'external_access_token_id' => $hrToken->id,
        'laravel_session_id' => 'test-hr-sess',
        'device_cookie_hash' => hash('sha256', $deviceCookie),
        'ua_hash' => hash('sha256', strtolower($ua)),
        'last_ip' => '127.0.0.1',
        'idle_expires_at' => now()->addMinutes(30),
        'absolute_expires_at' => now()->addHours(4),
    ]);

    $this->actingAs($hr, 'external')
        ->withSession(['intralink_ext_session_uuid' => $hrExtSession->uuid])
        ->withCookie(config('intralink.security.device_cookie_name'), $deviceCookie)
        ->withHeader('User-Agent', $ua)
        ->get('/hr')->assertOk();
    $this->actingAs($hr, 'external')
        ->withSession(['intralink_ext_session_uuid' => $hrExtSession->uuid])
        ->withCookie(config('intralink.security.device_cookie_name'), $deviceCookie)
        ->withHeader('User-Agent', $ua)
        ->get('/supervisor')->assertForbidden();

    $csvContact = CompanyContact::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();
    $csvToken = \App\Models\ExternalAccessToken::create([
        'uuid' => (string) \Illuminate\Support\Str::uuid(),
        'user_id' => $csv->id,
        'company_id' => $csvContact->company_id,
        'contact_id' => $csvContact->id,
        'role_scope' => 'company_supervisor',
        'action_scope' => 'PORTAL_ACCESS',
        'token_hash' => hash('sha256', 'csv-test-tok'),
        'status' => \App\Enums\ExternalTokenStatus::Consumed,
        'expires_at' => now()->addMinutes(15),
        'consumed_at' => now(),
    ]);
    $csvExtSession = \App\Models\ExternalSession::create([
        'uuid' => (string) \Illuminate\Support\Str::uuid(),
        'user_id' => $csv->id,
        'company_id' => $csvContact->company_id,
        'contact_id' => $csvContact->id,
        'external_access_token_id' => $csvToken->id,
        'laravel_session_id' => 'test-csv-sess',
        'device_cookie_hash' => hash('sha256', $deviceCookie),
        'ua_hash' => hash('sha256', strtolower($ua)),
        'last_ip' => '127.0.0.1',
        'idle_expires_at' => now()->addMinutes(30),
        'absolute_expires_at' => now()->addHours(4),
    ]);

    $this->actingAs($csv, 'external')
        ->withSession(['intralink_ext_session_uuid' => $csvExtSession->uuid])
        ->withCookie(config('intralink.security.device_cookie_name'), $deviceCookie)
        ->withHeader('User-Agent', $ua)
        ->get('/supervisor')->assertOk();
    $this->actingAs($csv, 'external')
        ->withSession(['intralink_ext_session_uuid' => $csvExtSession->uuid])
        ->withCookie(config('intralink.security.device_cookie_name'), $deviceCookie)
        ->withHeader('User-Agent', $ua)
        ->get('/hr')->assertForbidden();
});

it('never bypasses OTP login for external demo switcher personas and respects DEMO_SWITCHER_ENABLED', function () {
    config(['intralink.demo_switcher' => true]);
    $this->post('/demo/switch/chr_nadia')
        ->assertRedirect('/visitor')
        ->assertSessionHas('status');
    expect(auth('external')->check())->toBeFalse();

    config(['intralink.demo_switcher' => false]);
    $this->post('/demo/switch/student_aiman')->assertNotFound();
});

it('enforces eligibility gates, briefing Time In, and mandatory override remarks', function () {
    $kavitha = StudentProfile::where('student_id_no', 'UTN202300104')->firstOrFail();
    $chong = StudentProfile::where('student_id_no', 'UTN202300103')->firstOrFail();
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $session = BriefingSession::firstOrFail();

    expect($kavitha->isEligibleForApplication())->toBeFalse()
        ->and($chong->isEligibleForApplication())->toBeFalse();

    app(RecordBriefingAttendanceAction::class)->execute($session, $kavitha, '127.0.0.1');
    expect($kavitha->refresh()->isEligibleForApplication())->toBeTrue();

    expect(fn() => app(OverrideStudentEligibilityAction::class)->execute($chong, $admin, true, 'short'))
        ->toThrow(InvalidArgumentException::class);

    app(OverrideStudentEligibilityAction::class)->execute($chong, $admin, true, 'Approved after academic advisor verification.');
    expect($chong->refresh()->isEligibleForApplication())->toBeTrue();
});

it('blocks pending companies/contacts and enforces max_active_applications = 3', function () {
    $kavitha = StudentProfile::where('student_id_no', 'UTN202300104')->firstOrFail();
    $kavitha->semester->update(['max_active_applications' => 3]);
    $session = BriefingSession::firstOrFail();
    app(RecordBriefingAttendanceAction::class)->execute($session, $kavitha, '127.0.0.1');
    $kavitha->refresh();

    $submit = app(SubmitApplicationAction::class);

    // Pending company blocked
    $pendingCo = Company::where('verification_status', VerificationStatus::Pending->value)->firstOrFail();
    $pendingCoContact = $pendingCo->contacts()->firstOrFail();
    expect(fn() => $submit->execute($kavitha, $pendingCo, $pendingCoContact))
        ->toThrow(DomainException::class, 'not yet verified');

    // Pending contact on verified company blocked
    $nusantara = Company::where('ssm_number', '201901012345 (1321673-X)')->firstOrFail();
    $unverifiedContact = CompanyContact::where('email', 'mariam.newcsv@nusantaracloud.test')->firstOrFail();
    expect(fn() => $submit->execute($kavitha, $nusantara, $unverifiedContact))
        ->toThrow(DomainException::class, 'pending verification');

    // 3 verified active apps succeed, 4th blocked
    $verifiedCompanies = Company::where('verification_status', VerificationStatus::Verified->value)
        ->with(['contacts' => fn($q) => $q->where('is_active', true)->where('verification_status', VerificationStatus::Verified->value)])
        ->take(4)->get();

    for ($i = 0; $i < 3; $i++) {
        $app = $submit->execute($kavitha, $verifiedCompanies[$i], $verifiedCompanies[$i]->contacts->first());
        expect($app->coverLetterDocument)->not->toBeNull();
    }

    expect(fn() => $submit->execute($kavitha, $verifiedCompanies[3], $verifiedCompanies[3]->contacts->first()))
        ->toThrow(DomainException::class, 'Maximum active applications (3)');
});

it('atomically locks out sibling applications when a student accepts one offer and shows unmasked NRIC in Cover Letter PDF', function () {
    $nurul = StudentProfile::where('student_id_no', 'UTN202300102')->firstOrFail();
    $offeredApp = Application::where('reference_no', 'UTN/INTRA/2026-S2/0002')->firstOrFail();
    $siblingApp = Application::where('reference_no', 'UTN/INTRA/2026-S2/0003')->firstOrFail();
    $hafiz = User::where('email', 'hafiz.hr@sinarcyber.test')->firstOrFail();

    // Generate Cover Letter PDF & assert unmasked NRIC is rendered while DB remains encrypted
    $html = view('pdf.cover-letter', [
        'application' => $offeredApp->load(['studentProfile.user', 'studentProfile.programme.institute', 'company', 'contact', 'semester', 'opening']),
        'student' => $nurul,
        'user' => $nurul->user,
        'programme' => $nurul->programme,
        'company' => $offeredApp->company,
        'contact' => $offeredApp->contact,
        'semester' => $offeredApp->semester,
        'universityName' => config('intralink.university_name'),
        'shortCode' => config('intralink.university_short_code'),
        'unitName' => config('intralink.unit_name'),
        'nric' => $nurul->nric,
        'issuedDate' => now()->format('d F Y'),
    ])->render();

    expect($html)->toContain('030822-14-6214')
        ->and($html)->not->toContain('******-**-6214')
        ->and($html)->not->toContain('UniKL');

    $rawEncrypted = \Illuminate\Support\Facades\DB::table('student_profiles')
        ->where('id', $nurul->id)
        ->value('nric_encrypted');
    expect($rawEncrypted)->not->toContain('030822-14-6214');

    $pdfBytes = app(CoverLetterPdfService::class)->streamBytes($offeredApp);
    expect(str_starts_with($pdfBytes, '%PDF-'))->toBeTrue();

    // Accept Nusantara offer -> Sinar sibling flipped to LOCKED_OUT
    $result = app(AcceptStudentOfferAction::class)->execute($offeredApp);
    expect($result['accepted']->status)->toBe(ApplicationStatus::AcceptedByStudent)
        ->and($result['locked_out_count'])->toBe(1)
        ->and($siblingApp->refresh()->status)->toBe(ApplicationStatus::LockedOut);

    // Sibling HR blocked with exact blueprint message
    expect(fn() => app(RespondToApplicationAction::class)->execute($siblingApp, $hafiz, ApplicationStatus::Offered, ['hr_allowance_amount' => 1000]))
        ->toThrow(DomainException::class, RespondToApplicationAction::LOCKED_OUT_MESSAGE);
});

it('activates INTRA_ACTIVE on dual Report Duty, locks Month-1 entries, and hides CSV evals until GRADED', function () {
    // 1. Verify Aiman's seeded locked Month-1 entry is immutable
    $lockedEntry = LogbookEntry::where('is_locked', true)->firstOrFail();
    expect(fn() => $lockedEntry->update(['title' => 'Hacked']))->toThrow(ImmutableRecordException::class);
    expect(fn() => $lockedEntry->delete())->toThrow(ImmutableRecordException::class);
    expect(fn() => app(SaveDailyEntryAction::class)->execute($lockedEntry->placement, [
        'entry_date' => $lockedEntry->entry_date->toDateString(),
        'title' => 'Bypass',
        'task_description' => 'Attempted bypass',
        'activities_produced' => 'Attempted bypass',
        'comments_conclusion' => 'Attempted bypass',
    ], $lockedEntry))->toThrow(ImmutableRecordException::class);

    // 2. Confirmed Decision #3: CSV evaluation scores/remarks hidden from Student until GRADED
    $aimanUser = User::where('email', 'aiman.hakim@student.utn.test')->firstOrFail();
    $eval1 = Evaluation::where('eval_type', EvaluationType::Eval1->value)->firstOrFail();
    expect(Gate::forUser($aimanUser)->allows('viewScoresAndRemarks', $eval1))->toBeFalse();

    $eval1->placement->forceFill(['status' => PlacementStatus::Graded])->save();
    $eval1->refresh();
    expect(Gate::forUser($aimanUser)->allows('viewScoresAndRemarks', $eval1))->toBeTrue();

    // 3. Full Confirm -> Assign USV -> Dual Report Duty -> INTRA_ACTIVE flow on Nurul
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $usv = User::where('email', 'usv.razak@utn.test')->firstOrFail();
    $nadia = User::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $danielContact = CompanyContact::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();

    $offeredApp = Application::where('reference_no', 'UTN/INTRA/2026-S2/0002')->firstOrFail();
    app(AcceptStudentOfferAction::class)->execute($offeredApp);
    $placement = app(ConfirmPlacementAction::class)->execute($offeredApp->refresh(), $admin);
    expect($placement->status)->toBe(PlacementStatus::Confirmed);

    $placement = app(AssignUsvAction::class)->execute($placement, $usv, $admin);
    expect($placement->status)->toBe(PlacementStatus::UsvAssigned);

    $placement = app(SubmitStudentReportDutyAction::class)->execute($placement, [
        'student_practical_address' => 'Residensi Cyberjaya',
        'student_state' => 'Selangor',
        'student_city' => 'Cyberjaya',
        'student_postcode' => '63000',
        'student_contact_no' => '011-9999888',
        'student_report_duty_date' => now()->toDateString(),
    ]);
    expect($placement->status)->toBe(PlacementStatus::ReportDutyPartial);

    $placement = app(SubmitChrReportDutyAction::class)->execute($placement, $nadia, [
        'chr_main_office_confirmed' => true,
        'chr_site_address_different' => false,
        'chr_company_branch' => 'Cyberjaya HQ',
    ], $danielContact);

    expect($placement->status)->toBe(PlacementStatus::IntraActive)
        ->and($placement->logbookMonths()->count())->toBe(5)
        ->and($placement->evaluations()->count())->toBe(2);

    // 4. Verify contact provisioning creates passwordless external user
    $mariam = CompanyContact::where('email', 'mariam.newcsv@nusantaracloud.test')->firstOrFail();
    app(VerifyCompanyContactAction::class)->execute($mariam, $admin, VerificationStatus::Verified, 'Verified', UserRole::CompanySupervisor);
    $mariam->refresh();
    expect($mariam->is_active)->toBeTrue()
        ->and($mariam->user->is_external)->toBeTrue()
        ->and($mariam->user->password)->toBeNull()
        ->and($mariam->user->hasRole(UserRole::CompanySupervisor->value, 'external'))->toBeTrue();
});
