<?php

declare(strict_types=1);

namespace App\Http\Controllers\External;

use App\Actions\ZeroTrust\IssueStepUpOtpAction;
use App\Actions\ZeroTrust\VerifyStepUpOtpAction;
use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Models\OtpChallenge;
use App\Services\ZeroTrust\ExternalSessionContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class StepUpOtpController extends Controller
{
    public function show(
        Request $request,
        string $purpose,
        ExternalSessionContext $context,
        IssueStepUpOtpAction $issuer,
    ): View|RedirectResponse {
        $otpPurpose = OtpPurpose::tryFrom($purpose);
        if (! $otpPurpose || $otpPurpose === OtpPurpose::LoginMfa) {
            abort(404);
        }

        $session = $context->session();
        if (! $session) {
            return redirect()->route('visitor');
        }

        $challenge = $issuer->execute($session, $otpPurpose, $request->ip(), $request->userAgent());

        return view('external.step-up-modal', [
            'challenge' => $challenge,
            'purpose' => $otpPurpose,
            'returnTo' => $session->token->role_scope === 'company_hr' ? '/hr' : '/supervisor',
        ]);
    }

    public function verify(
        Request $request,
        OtpChallenge $challenge,
        ExternalSessionContext $context,
        VerifyStepUpOtpAction $verifier,
    ): RedirectResponse {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $session = $context->session();
        if (! $session) {
            return redirect()->route('visitor');
        }

        try {
            $verifier->execute($session, $challenge, (string) $data['code']);
            $target = $session->token->role_scope === 'company_hr' ? '/hr' : '/supervisor';

            return redirect()->to($target)->with('status', "Step-up OTP verified for {$challenge->purpose->value} (valid for 5 minutes).");
        } catch (Throwable $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }
    }
}
