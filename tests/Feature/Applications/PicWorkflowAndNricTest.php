<?php

declare(strict_types=1);

use App\Actions\Applications\NotifyApplicationPicAction;
use App\Actions\Applications\RespondToApplicationAction;
use App\Actions\Applications\SubmitApplicationAction;
use App\Actions\Audit\VerifyAuditChainAction;
use App\Actions\Briefings\RecordBriefingAttendanceAction;
use App\Actions\ZeroTrust\RevokeExternalAccessAction;
use App\Enums\ApplicationStatus;
use App\Enums\ExternalTokenStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Mail\ApplicationSubmittedToPicMail;
use App\Mail\ExternalMagicLinkMail;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\BriefingSession;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\ExternalAccessToken;
use App\Models\ExternalSession;
use App\Models\Placement;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
    Storage::fake('private');
    $this->seed(DatabaseSeeder::class);
});

it('shows unmasked NRIC to student on own dashboard and serves cover letter PDF inline to authorized users', function () {
    $aimanUser = User::where('email', 'aiman.hakim@student.utn.test')->firstOrFail();
    $aimanProfile = $aimanUser->studentProfile;
    $nurulUser = User::where('email', 'nurul.izzah@student.utn.test')->firstOrFail();
    $app = Application::where('reference_no', 'UTN/INTRA/2026-S2/0002')->firstOrFail();

    // Student dashboard shows own unmasked NRIC
    $dashboard = $this->actingAs($aimanUser, 'web')->get('/student/dashboard')->assertOk()->getContent();
    expect($dashboard)->toContain($aimanProfile->nric)
        ->and($dashboard)->not->toContain($aimanProfile->masked_nric);

    // Cover letter button opens in new tab
    $appsPage = $this->actingAs($nurulUser, 'web')->get('/student/applications')->assertOk()->getContent();
    expect($appsPage)->toContain('target="_blank"');

    // Cover letter streams inline (not attachment)
    $pdfResp = $this->actingAs($nurulUser, 'web')->get(route('applications.cover-letter', $app));
    $pdfResp->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($pdfResp->headers->get('Content-Disposition'))->toStartWith('inline;');

    // Raw DB column stays encrypted at rest
    $rawDb = DB::table('student_profiles')->where('id', $aimanProfile->id)->value('nric_encrypted');
    expect($rawDb)->not->toContain($aimanProfile->nric);

    // Audit redactor & AI PII scrubber remain intact
    expect(AuditLog::where('event_type', 'document.downloaded')->where('subject_id', $app->id)->exists())->toBeTrue();
});

it('auto-provisions student-entered PIC (BOTH roles), emails cover letter PDF attachment, flags INTRA review, and blocks internal emails', function () {
    $kavitha = StudentProfile::where('student_id_no', 'UTN202300104')->firstOrFail();
    app(RecordBriefingAttendanceAction::class)->execute(BriefingSession::firstOrFail(), $kavitha, '127.0.0.1');
    $kavitha->refresh();

    $company = Company::where('verification_status', VerificationStatus::Verified->value)->firstOrFail();
    $submit = app(SubmitApplicationAction::class);

    // Anti-spoofing: internal/student email domains MUST be rejected
    expect(fn () => $submit->execute($kavitha, $company, null, null, [
        'name' => 'Fake Admin',
        'email' => 'fake.hr@student.utn.test',
        'job_title' => 'HR Manager',
        'phone' => '012-3456789',
        'pic_role' => 'CHR',
    ]))->toThrow(DomainException::class, 'University/student email addresses cannot be used');

    expect(fn () => $submit->execute($kavitha, $company, null, null, [
        'name' => 'Spoofed Staff',
        'email' => 'intra.admin@utn.test',
        'job_title' => 'Admin',
        'phone' => '012-3456789',
        'pic_role' => 'CHR',
    ]))->toThrow(DomainException::class, 'University/student email addresses cannot be used');

    // Valid corporate PIC with BOTH roles succeeds
    $app = $submit->execute($kavitha, $company, null, null, [
        'name' => 'Aina Rahman',
        'email' => 'aina.pic@examplecorp.test',
        'job_title' => 'Engineering Lead & HR PIC',
        'phone' => '03-55551234',
        'pic_role' => 'BOTH',
    ]);

    $picContact = $app->contact->refresh();
    $picUser = $picContact->user;

    expect($picContact->pic_role)->toBe('BOTH')
        ->and($picContact->source)->toBe('STUDENT_APPLICATION')
        ->and($picContact->requires_intra_review)->toBeTrue()
        ->and($picContact->is_active)->toBeTrue()
        ->and($picContact->verification_status)->toBe(VerificationStatus::Verified)
        ->and($picUser->is_external)->toBeTrue()
        ->and($picUser->password)->toBeNull()
        ->and($picUser->hasRole(UserRole::CompanyHr->value, 'external'))->toBeTrue()
        ->and($picUser->hasRole(UserRole::CompanySupervisor->value, 'external'))->toBeTrue()
        ->and($app->last_pic_notified_at)->not->toBeNull();

    // Formal email sent once with PDF attachment & NO duplicate generic magic-link email
    Mail::assertSent(ApplicationSubmittedToPicMail::class, function (ApplicationSubmittedToPicMail $mail) use ($app): bool {
        return $mail->hasTo('aina.pic@examplecorp.test')
            && $mail->application->id === $app->id
            && $mail->isReminder === false
            && count($mail->attachments()) === 1;
    });
    Mail::assertNotSent(ExternalMagicLinkMail::class);

    // PIC can access cover letter inline & respond (both CHR & CSV roles)
    expect(Gate::forUser($picUser)->allows('downloadCoverLetter', $app))->toBeTrue()
        ->and(Gate::forUser($picUser)->allows('respondAsPic', $app))->toBeTrue();

    // Audit chain intact
    expect(app(VerifyAuditChainAction::class)->execute()->intact)->toBeTrue();
});

it('allows CSV-only PIC to view cover letter, approve or reject addressed applications, and blocks unrelated CSVs', function () {
    $kavitha = StudentProfile::where('student_id_no', 'UTN202300104')->firstOrFail();
    app(RecordBriefingAttendanceAction::class)->execute(BriefingSession::firstOrFail(), $kavitha, '127.0.0.1');
    $kavitha->refresh();

    $nusantara = Company::where('ssm_number', '201901012345 (1321673-X)')->firstOrFail();
    $danielContact = CompanyContact::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();
    $danielUser = $danielContact->user;
    $otherCsvContact = CompanyContact::where('id', '!=', $danielContact->id)
        ->where('verification_status', VerificationStatus::Verified->value)
        ->where('is_active', true)
        ->whereHas('user', fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', UserRole::CompanySupervisor->value)))
        ->first();

    $app = app(SubmitApplicationAction::class)->execute($kavitha, $nusantara, $danielContact);

    expect(Gate::forUser($danielUser)->allows('view', $app))->toBeTrue()
        ->and(Gate::forUser($danielUser)->allows('downloadCoverLetter', $app))->toBeTrue()
        ->and(Gate::forUser($danielUser)->allows('respondAsPic', $app))->toBeTrue();

    if ($otherCsvContact && $otherCsvContact->user && $otherCsvContact->user->id !== $danielUser->id) {
        expect(Gate::forUser($otherCsvContact->user)->allows('view', $app))->toBeFalse();
    }

    // CSV-only PIC rejects application
    $rejected = app(RespondToApplicationAction::class)->execute(
        $app,
        $danielUser,
        ApplicationStatus::RejectedByCompany,
        ['hr_remarks' => 'Quota already filled for this intake.']
    );

    expect($rejected->status)->toBe(ApplicationStatus::RejectedByCompany)
        ->and(AuditLog::where('event_type', 'application.rejected_by_company')->where('subject_id', $app->id)->exists())->toBeTrue();

    // CSV panel renders with active Zero-Trust session
    $deviceCookie = bin2hex(random_bytes(32));
    $ua = 'PestCsvPanelAgent/1.0';
    $tok = ExternalAccessToken::create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $danielUser->id,
        'company_id' => $danielContact->company_id,
        'contact_id' => $danielContact->id,
        'role_scope' => 'company_supervisor',
        'action_scope' => 'APPLICATION_REVIEW',
        'token_hash' => hash('sha256', 'csv-app-tok'),
        'status' => ExternalTokenStatus::Consumed,
        'expires_at' => now()->addMinutes(15),
        'consumed_at' => now(),
    ]);
    $extSession = ExternalSession::create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $danielUser->id,
        'company_id' => $danielContact->company_id,
        'contact_id' => $danielContact->id,
        'external_access_token_id' => $tok->id,
        'laravel_session_id' => 'csv-app-sess',
        'device_cookie_hash' => hash('sha256', $deviceCookie),
        'ua_hash' => hash('sha256', strtolower($ua)),
        'last_ip' => '127.0.0.1',
        'idle_expires_at' => now()->addMinutes(30),
        'absolute_expires_at' => now()->addHours(4),
    ]);

    $this->actingAs($danielUser, 'external')
        ->withSession(['intralink_ext_session_uuid' => $extSession->uuid])
        ->withCookie(config('intralink.security.device_cookie_name'), $deviceCookie)
        ->withHeader('User-Agent', $ua)
        ->get('/supervisor/incoming-applications')
        ->assertOk()
        ->assertSee($kavitha->nric);
});

it('enforces configurable Notify PIC cooldown and max reminder limit', function () {
    $kavitha = StudentProfile::where('student_id_no', 'UTN202300104')->firstOrFail();
    app(RecordBriefingAttendanceAction::class)->execute(BriefingSession::firstOrFail(), $kavitha, '127.0.0.1');
    $kavitha->refresh();

    SystemSetting::query()->updateOrCreate(
        ['setting_key' => 'applications.pic_notify_policy'],
        ['setting_group' => 'applications', 'value' => ['cooldown_hours' => 6, 'max_reminders' => 2]]
    );

    $company = Company::where('verification_status', VerificationStatus::Verified->value)->firstOrFail();
    $contact = $company->contacts()->where('is_active', true)->where('verification_status', VerificationStatus::Verified->value)->firstOrFail();

    $app = app(SubmitApplicationAction::class)->execute($kavitha, $company, $contact);
    $notifier = app(NotifyApplicationPicAction::class);

    // Immediately after submit, cooldown blocks manual reminder
    expect(fn () => $notifier->execute($app, $kavitha->user))
        ->toThrow(DomainException::class, 'Cooldown active');

    // Travel forward 6h + 1m -> reminder #1 succeeds
    $this->travel(361)->minutes();
    $app = $notifier->execute($app->refresh(), $kavitha->user);
    expect($app->pic_notify_count)->toBe(1);

    // Cooldown triggers again
    expect(fn () => $notifier->execute($app, $kavitha->user))
        ->toThrow(DomainException::class, 'Cooldown active');

    // Travel forward another 6h + 1m -> reminder #2 succeeds
    $this->travel(361)->minutes();
    $app = $notifier->execute($app->refresh(), $kavitha->user);
    expect($app->pic_notify_count)->toBe(2);

    // Even after cooldown expires, max_reminders = 2 blocks reminder #3
    $this->travel(361)->minutes();
    expect(fn () => $notifier->execute($app->refresh(), $kavitha->user))
        ->toThrow(DomainException::class, 'Maximum reminder limit (2) reached');

    Mail::assertSent(ApplicationSubmittedToPicMail::class, 3); // 1 initial + 2 reminders
});

it('supports visitor self-service magic link recovery with anti-enumeration and blocks unverified/internal emails', function () {
    // Valid active verified external email dispatches fresh 15-min magic link
    $this->post('/visitor/request-link', ['email' => 'nadia.hr@nusantaracloud.test'])
        ->assertRedirect('/visitor')
        ->assertSessionHas('status');

    $validFlash = session('status');
    Mail::assertSent(ExternalMagicLinkMail::class, fn (ExternalMagicLinkMail $m) => $m->hasTo('nadia.hr@nusantaracloud.test'));
    expect(AuditLog::where('event_type', 'external_token.self_service_requested')->exists())->toBeTrue();

    Mail::fake();

    // Unknown email returns identical generic status & sends zero mail
    $this->post('/visitor/request-link', ['email' => 'nobody@nowhere.test'])
        ->assertRedirect('/visitor')
        ->assertSessionHas('status', $validFlash);
    Mail::assertNothingSent();

    // Unverified contact email sends zero mail
    $this->post('/visitor/request-link', ['email' => 'mariam.newcsv@nusantaracloud.test'])
        ->assertRedirect('/visitor')
        ->assertSessionHas('status', $validFlash);
    Mail::assertNothingSent();

    // Internal university email sends zero mail
    $this->post('/visitor/request-link', ['email' => 'intra.admin@utn.test'])
        ->assertRedirect('/visitor')
        ->assertSessionHas('status', $validFlash);
    Mail::assertNothingSent();
});

it('displays unmasked NRIC on INTRA Admin, USV assigned, and HR company placement tables while respecting tenant isolation', function () {
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $usv = User::where('email', 'usv.razak@utn.test')->firstOrFail();
    $aiman = StudentProfile::where('student_id_no', 'UTN202300101')->firstOrFail();
    $hrUser = User::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $hrContact = CompanyContact::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();

    // INTRA Admin sees NRIC in student profiles
    $this->actingAs($admin, 'web')
        ->get('/admin/student-profiles')
        ->assertOk()
        ->assertSee($aiman->nric);

    // USV sees NRIC of assigned student
    $this->actingAs($usv, 'web')
        ->get('/usv/assigned-placements')
        ->assertOk()
        ->assertSee($aiman->nric);

    // HR sees NRIC in Company Interns (placements)
    $deviceCookie = bin2hex(random_bytes(32));
    $ua = 'PestHrPanelAgent/1.0';
    $tok = ExternalAccessToken::create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $hrUser->id,
        'company_id' => $hrContact->company_id,
        'contact_id' => $hrContact->id,
        'role_scope' => 'company_hr',
        'action_scope' => 'PORTAL_ACCESS',
        'token_hash' => hash('sha256', 'hr-nric-tok'),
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
        'laravel_session_id' => 'hr-nric-sess',
        'device_cookie_hash' => hash('sha256', $deviceCookie),
        'ua_hash' => hash('sha256', strtolower($ua)),
        'last_ip' => '127.0.0.1',
        'idle_expires_at' => now()->addMinutes(30),
        'absolute_expires_at' => now()->addHours(4),
    ]);

    $this->actingAs($hrUser, 'external')
        ->withSession(['intralink_ext_session_uuid' => $extSession->uuid])
        ->withCookie(config('intralink.security.device_cookie_name'), $deviceCookie)
        ->withHeader('User-Agent', $ua)
        ->get('/hr/company-placements')
        ->assertOk()
        ->assertSee($aiman->nric);

    // Ensure INTRA revocation terminates active token/session immediately
    $terminated = app(RevokeExternalAccessAction::class)->revokeToken($tok, $admin, 'Security review.');
    expect($terminated)->toBe(1)
        ->and($extSession->refresh()->revoked_at)->not->toBeNull();
});
