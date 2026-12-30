<?php

declare(strict_types=1);

use App\Actions\ZeroTrust\ClickMagicLinkAction;
use App\Actions\ZeroTrust\IssueExternalMagicLinkAction;
use App\Actions\ZeroTrust\IssueStepUpOtpAction;
use App\Actions\ZeroTrust\RevokeExternalAccessAction;
use App\Actions\ZeroTrust\VerifyLoginOtpAction;
use App\Actions\ZeroTrust\VerifyStepUpOtpAction;
use App\Enums\ExternalTokenStatus;
use App\Enums\OtpPurpose;
use App\Enums\OtpStatus;
use App\Enums\UserRole;
use App\Exceptions\MfaDriverNotConfiguredException;
use App\Mail\ExternalMagicLinkMail;
use App\Mail\ExternalOtpMail;
use App\Models\CompanyContact;
use App\Models\ExternalAccessToken;
use App\Models\User;
use App\Services\ZeroTrust\DeviceFingerprintService;
use App\Services\ZeroTrust\Mfa\TotpChannel;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
    $this->seed(DatabaseSeeder::class);
});

it('hashes magic links, blocks unverified contacts, and dispatches real link from Demo Switcher without bypassing OTP', function () {
    $mariam = CompanyContact::where('email', 'mariam.newcsv@nusantaracloud.test')->firstOrFail();
    expect(fn () => app(IssueExternalMagicLinkAction::class)->execute($mariam, UserRole::CompanySupervisor))
        ->toThrow(DomainException::class, 'pending verification');

    config(['intralink.demo_switcher' => true]);
    $this->post('/demo/switch/chr_nadia')
        ->assertRedirect('/visitor')
        ->assertSessionHas('status');

    expect(auth('external')->check())->toBeFalse();
    Mail::assertSent(ExternalMagicLinkMail::class, fn ($m) => $m->hasTo('nadia.hr@nusantaracloud.test'));

    $tokenRow = ExternalAccessToken::latest('id')->firstOrFail();
    expect(strlen($tokenRow->token_hash))->toBe(64)
        ->and($tokenRow->status)->toBe(ExternalTokenStatus::Issued);
});

it('runs full magic link -> OTP -> single-use consume -> device-bound session -> step-up -> instant revocation lifecycle', function () {
    $danielContact = CompanyContact::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();
    $nadiaUser = User::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $hafizUser = User::where('email', 'hafiz.hr@sinarcyber.test')->firstOrFail();
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();

    // 1. Issue signed magic link
    $issued = app(IssueExternalMagicLinkAction::class)->execute($danielContact, UserRole::CompanySupervisor, 'EVALUATION', null, $admin);
    $token = $issued['token'];
    parse_str((string) parse_url($issued['signed_url'], PHP_URL_QUERY), $query);
    $rawToken = (string) ($query['token'] ?? '');
    expect($token->token_hash)->toBe(hash('sha256', $rawToken));

    // 2. Click valid signed URL -> does NOT authenticate, issues 6-digit OTP
    $this->get($issued['signed_url'])->assertRedirect();
    expect(auth('external')->check())->toBeFalse();
    $token->refresh();
    expect($token->status)->toBe(ExternalTokenStatus::OtpPending);

    $otpCode = null;
    Mail::assertSent(ExternalOtpMail::class, function (ExternalOtpMail $mail) use (&$otpCode) {
        $otpCode = $mail->code;

        return $mail->purpose === OtpPurpose::LoginMfa && preg_match('/^\d{6}$/', $mail->code) === 1;
    });

    $challenge = $token->otpChallenges()->latest('id')->firstOrFail();

    // 3. Wrong OTP fails & increments attempts
    expect(fn () => app(VerifyLoginOtpAction::class)->execute($challenge, '000000', 'sess-1', '127.0.0.1', 'UA/1'))
        ->toThrow(DomainException::class);
    expect($challenge->refresh()->attempts)->toBe(1);

    // 4. Correct OTP consumes token atomically & creates device-bound session
    $res = app(VerifyLoginOtpAction::class)->execute($challenge->refresh(), (string) $otpCode, 'sess-1', '127.0.0.1', 'UA/1');
    expect($token->refresh()->status)->toBe(ExternalTokenStatus::Consumed)
        ->and($res['redirect_path'])->toBe('/supervisor');

    // 5. Replay consumed link fails
    expect(fn () => app(ClickMagicLinkAction::class)->execute($token->uuid, $rawToken, '127.0.0.1', 'UA/1'))
        ->toThrow(DomainException::class, 'already been used');

    // 6. Loopback IPv4/IPv6 drift is tolerated; mismatched device cookie terminates session
    $fp = app(DeviceFingerprintService::class);
    expect($fp->ipMatches('127.0.0.1', '::1'))->toBeTrue()
        ->and($fp->ipMatches('127.0.0.1', '203.0.113.9'))->toBeFalse();

    $extSession = $res['session'];
    $danielUser = $danielContact->user;

    $this->actingAs($danielUser, 'external')
        ->withSession(['intralink_ext_session_uuid' => $extSession->uuid])
        ->withCookie($fp->cookieName(), $res['device_cookie'])
        ->withHeader('User-Agent', 'UA/1')
        ->get('/supervisor')->assertOk();

    $this->actingAs($danielUser, 'external')
        ->withSession(['intralink_ext_session_uuid' => $extSession->uuid])
        ->withCookie($fp->cookieName(), 'tampered-device-cookie')
        ->withHeader('User-Agent', 'UA/1')
        ->get('/supervisor')->assertRedirect('/external/session-revoked');

    // 7. Foreign company CHR CANNOT revoke Nusantara's CSV link; same-company CHR CAN
    expect(Gate::forUser($hafizUser)->allows('revoke', $token))->toBeFalse()
        ->and(Gate::forUser($nadiaUser)->allows('revoke', $token))->toBeTrue();

    // Re-enable session for step-up OTP verification test
    $extSession->forceFill(['revoked_at' => null, 'revoke_reason' => null])->save();
    $stepChallenge = app(IssueStepUpOtpAction::class)->execute($extSession, OtpPurpose::StepUpEvaluation, '127.0.0.1', 'UA/1');
    $stepCode = null;
    Mail::assertSent(ExternalOtpMail::class, function (ExternalOtpMail $mail) use (&$stepCode) {
        if ($mail->purpose === OtpPurpose::StepUpEvaluation) {
            $stepCode = $mail->code;

            return true;
        }

        return false;
    });
    $verified = app(VerifyStepUpOtpAction::class)->execute($extSession, $stepChallenge, (string) $stepCode);
    expect(app(VerifyStepUpOtpAction::class)->hasValidStepUp($verified, OtpPurpose::StepUpEvaluation))->toBeTrue();

    // 8. Manual revocation terminates active sessions immediately
    $terminated = app(RevokeExternalAccessAction::class)->revokeToken($token, $nadiaUser, 'Supervisor rotated off project.');
    expect($terminated)->toBe(1)
        ->and($token->refresh()->status)->toBe(ExternalTokenStatus::Revoked)
        ->and($extSession->refresh()->revoked_at)->not->toBeNull();
});

it('locks OTP challenge after 5 failed attempts and provides pluggable TOTP stub', function () {
    $danielContact = CompanyContact::where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();
    $issued = app(IssueExternalMagicLinkAction::class)->execute($danielContact, UserRole::CompanySupervisor);
    parse_str((string) parse_url($issued['signed_url'], PHP_URL_QUERY), $query);
    $challenge = app(ClickMagicLinkAction::class)->execute($issued['token']->uuid, (string) $query['token'], '127.0.0.1', 'UA/1');

    for ($i = 0; $i < 5; $i++) {
        try {
            app(VerifyLoginOtpAction::class)->execute($challenge->refresh(), '999999', 'sess-x', '127.0.0.1', 'UA/1');
        } catch (DomainException) {
            // expected
        }
    }

    expect($challenge->refresh()->status)->toBe(OtpStatus::Locked);

    expect(fn () => app(TotpChannel::class)->issueChallenge($danielContact->user, OtpPurpose::LoginMfa))
        ->toThrow(MfaDriverNotConfiguredException::class);
});

it('lazily resolves device-bound ExternalSessionContext for Livewire requests and returns to originating page after Step-Up OTP', function () {
    $nadiaContact = CompanyContact::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $nadiaUser = $nadiaContact->user;
    $issued = app(IssueExternalMagicLinkAction::class)->execute($nadiaContact, UserRole::CompanyHr);
    parse_str((string) parse_url($issued['signed_url'], PHP_URL_QUERY), $query);
    $loginChallenge = app(ClickMagicLinkAction::class)->execute($issued['token']->uuid, (string) $query['token'], '127.0.0.1', 'UA/Livewire');

    $loginCode = null;
    Mail::assertSent(ExternalOtpMail::class, function (ExternalOtpMail $mail) use (&$loginCode) {
        if ($mail->purpose === OtpPurpose::LoginMfa) {
            $loginCode = $mail->code;

            return true;
        }

        return false;
    });

    $res = app(VerifyLoginOtpAction::class)->execute($loginChallenge, (string) $loginCode, 'sess-lw', '127.0.0.1', 'UA/Livewire');
    $extSession = $res['session'];
    $fp = app(DeviceFingerprintService::class);

    // 1. Step-Up OTP preserves originating /hr/incoming-applications return_to
    $stepCode = null;
    $this->actingAs($nadiaUser, 'external')
        ->withSession(['intralink_ext_session_uuid' => $extSession->uuid])
        ->withCookie($fp->cookieName(), $res['device_cookie'])
        ->withHeader('User-Agent', 'UA/Livewire')
        ->get('/external/step-up/'.OtpPurpose::StepUpAcceptance->value.'?return_to='.urlencode('/hr/incoming-applications'))
        ->assertOk()
        ->assertSee('/hr/incoming-applications');

    Mail::assertSent(ExternalOtpMail::class, function (ExternalOtpMail $mail) use (&$stepCode) {
        if ($mail->purpose === OtpPurpose::StepUpAcceptance) {
            $stepCode = $mail->code;

            return true;
        }

        return false;
    });

    $stepChallenge = $extSession->otpChallenges()->where('purpose', OtpPurpose::StepUpAcceptance->value)->latest('id')->firstOrFail();

    $this->actingAs($nadiaUser, 'external')
        ->withSession(['intralink_ext_session_uuid' => $extSession->uuid])
        ->withCookie($fp->cookieName(), $res['device_cookie'])
        ->withHeader('User-Agent', 'UA/Livewire')
        ->post(route('external.step-up.verify', $stepChallenge->uuid), [
            'code' => (string) $stepCode,
            'return_to' => '/hr/incoming-applications',
        ])
        ->assertRedirect('/hr/incoming-applications');

    // 2. Simulate Livewire update where middleware did NOT call ExternalSessionContext::set()
    $req = \Illuminate\Http\Request::create('/livewire/update', 'POST');
    $req->setLaravelSession(app('session.store'));
    $req->session()->put('intralink_ext_session_uuid', $extSession->uuid);
    $req->cookies->set($fp->cookieName(), $res['device_cookie']);
    $req->headers->set('User-Agent', 'UA/Livewire');
    app()->instance('request', $req);
    \Illuminate\Support\Facades\Auth::guard('external')->setUser($nadiaUser);
    app()->forgetScopedInstances();

    $resolved = app(\App\Services\ZeroTrust\ExternalSessionContext::class)->session();
    expect($resolved)->not->toBeNull()
        ->and($resolved->id)->toBe($extSession->id)
        ->and(app(VerifyStepUpOtpAction::class)->hasValidStepUp($resolved, OtpPurpose::StepUpAcceptance))->toBeTrue();

    // 3. Tampered device cookie MUST still be rejected by lazy resolution
    $badReq = \Illuminate\Http\Request::create('/livewire/update', 'POST');
    $badReq->setLaravelSession(app('session.store'));
    $badReq->session()->put('intralink_ext_session_uuid', $extSession->uuid);
    $badReq->cookies->set($fp->cookieName(), 'tampered-cookie');
    $badReq->headers->set('User-Agent', 'UA/Livewire');
    app()->instance('request', $badReq);
    app()->forgetScopedInstances();

    expect(app(\App\Services\ZeroTrust\ExternalSessionContext::class)->session())->toBeNull();
});

it('auto-executes pending offer placement and evaluation submit payloads on Step-Up OTP verification', function () {
    $nadiaContact = CompanyContact::where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
    $nadiaUser = $nadiaContact->user;
    $fp = app(DeviceFingerprintService::class);

    // Login as Nadia [CHR]
    $issued = app(IssueExternalMagicLinkAction::class)->execute($nadiaContact, UserRole::CompanyHr);
    parse_str((string) parse_url($issued['signed_url'], PHP_URL_QUERY), $query);
    $loginChallenge = app(ClickMagicLinkAction::class)->execute($issued['token']->uuid, (string) $query['token'], '127.0.0.1', 'UA/Auto');
    $loginCode = null;
    Mail::assertSent(ExternalOtpMail::class, function (ExternalOtpMail $m) use (&$loginCode) {
        if ($m->purpose === OtpPurpose::LoginMfa) {
            $loginCode = $m->code;

            return true;
        }

        return false;
    });
    $res = app(VerifyLoginOtpAction::class)->execute($loginChallenge, (string) $loginCode, 'sess-auto', '127.0.0.1', 'UA/Auto');
    $extSession = $res['session'];

    // Create a fresh SUBMITTED application addressed to Nusantara Cloud
    $kavitha = \App\Models\StudentProfile::where('student_id_no', 'UTN202300104')->firstOrFail();
    $app = \App\Models\Application::create([
        'semester_id' => $kavitha->semester_id,
        'student_profile_id' => $kavitha->id,
        'company_id' => $nadiaContact->company_id,
        'contact_id' => $nadiaContact->id,
        'reference_no' => 'UTN/INTRA/TEST/AUTO01',
        'duration_weeks' => 24,
        'status' => \App\Enums\ApplicationStatus::Submitted,
    ]);

    $pendingPayload = [
        'purpose' => OtpPurpose::StepUpAcceptance->value,
        'type' => 'application_response',
        'payload' => [
            'application_id' => $app->id,
            'decision' => \App\Enums\ApplicationStatus::Offered->value,
            'data' => [
                'hr_facilities_provided' => true,
                'hr_accommodation_provided' => false,
                'hr_allowance_amount' => 1500,
                'hr_allowance_frequency' => 'MONTHLY',
                'hr_report_same_address' => true,
                'student_response_deadline' => now()->addDays(7)->toDateTimeString(),
                'hr_remarks' => 'Welcome aboard!',
            ],
        ],
        'return_to' => '/hr/incoming-applications',
        'summary' => "Offer Placement for Kavitha ({$app->reference_no})",
        'expires_at' => now()->addMinutes(10)->toIso8601String(),
    ];

    Mail::fake();

    $this->actingAs($nadiaUser, 'external')
        ->withSession([
            'intralink_ext_session_uuid' => $extSession->uuid,
            \App\Services\ZeroTrust\PendingStepUpActionService::SESSION_KEY => $pendingPayload,
        ])
        ->withCookie($fp->cookieName(), $res['device_cookie'])
        ->withHeader('User-Agent', 'UA/Auto')
        ->get('/external/step-up/'.OtpPurpose::StepUpAcceptance->value)
        ->assertOk()
        ->assertSee('automatically')
        ->assertSee($app->reference_no);

    $stepCode = null;
    Mail::assertSent(ExternalOtpMail::class, function (ExternalOtpMail $m) use (&$stepCode) {
        if ($m->purpose === OtpPurpose::StepUpAcceptance) {
            $stepCode = $m->code;

            return true;
        }

        return false;
    });
    $stepChallenge = $extSession->otpChallenges()->where('purpose', OtpPurpose::StepUpAcceptance->value)->latest('id')->firstOrFail();

    $this->actingAs($nadiaUser, 'external')
        ->withSession([
            'intralink_ext_session_uuid' => $extSession->uuid,
            \App\Services\ZeroTrust\PendingStepUpActionService::SESSION_KEY => $pendingPayload,
        ])
        ->withCookie($fp->cookieName(), $res['device_cookie'])
        ->withHeader('User-Agent', 'UA/Auto')
        ->post(route('external.step-up.verify', $stepChallenge->uuid), [
            'code' => (string) $stepCode,
        ])
        ->assertRedirect('/hr/incoming-applications')
        ->assertSessionMissing(\App\Services\ZeroTrust\PendingStepUpActionService::SESSION_KEY);

    $app->refresh();
    expect($app->status)->toBe(\App\Enums\ApplicationStatus::Offered)
        ->and((float) $app->hr_allowance_amount)->toBe(1500.0)
        ->and($app->hr_remarks)->toBe('Welcome aboard!')
        ->and(app(VerifyStepUpOtpAction::class)->hasValidStepUp($extSession->refresh(), OtpPurpose::StepUpAcceptance))->toBeFalse();
});
