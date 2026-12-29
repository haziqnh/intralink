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
