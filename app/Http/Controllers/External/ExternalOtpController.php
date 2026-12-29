<?php

declare(strict_types=1);

namespace App\Http\Controllers\External;

use App\Actions\ZeroTrust\VerifyLoginOtpAction;
use App\Enums\OtpStatus;
use App\Http\Controllers\Controller;
use App\Models\OtpChallenge;
use App\Services\ZeroTrust\DeviceFingerprintService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Throwable;

class ExternalOtpController extends Controller
{
    public function show(OtpChallenge $challenge): View|RedirectResponse
    {
        if ($challenge->status !== OtpStatus::Pending || $challenge->expires_at->isPast()) {
            return redirect()
                ->route('external.link-invalid')
                ->with('status', 'This verification challenge is expired, locked, or already used.');
        }

        return view('external.otp-verify', [
            'challenge' => $challenge,
        ]);
    }

    public function verify(
        Request $request,
        OtpChallenge $challenge,
        VerifyLoginOtpAction $action,
        DeviceFingerprintService $fingerprint,
    ): RedirectResponse {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        try {
            Auth::guard('external')->login($challenge->user);
            $request->session()->regenerate();

            $result = $action->execute(
                challenge: $challenge,
                submittedCode: (string) $data['code'],
                laravelSessionId: $request->session()->getId(),
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );

            $request->session()->put('intralink_ext_session_uuid', $result['session']->uuid);

            $cookie = Cookie::make(
                name: $fingerprint->cookieName(),
                value: $result['device_cookie'],
                minutes: (int) config('intralink.security.external_absolute_timeout_minutes', 240),
                path: '/',
                secure: (bool) config('session.secure', false),
                httpOnly: true,
                sameSite: 'lax',
            );

            return redirect()
                ->to($result['redirect_path'])
                ->withCookie($cookie);
        } catch (Throwable $e) {
            Auth::guard('external')->logout();

            return back()->withErrors(['code' => $e->getMessage()]);
        }
    }
}
