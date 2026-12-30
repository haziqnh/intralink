<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\ZeroTrust\VerifyStepUpOtpAction;
use App\Enums\OtpPurpose;
use App\Services\ZeroTrust\ExternalSessionContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireStepUpOtp
{
    public function __construct(
        private readonly ExternalSessionContext $context,
        private readonly VerifyStepUpOtpAction $stepUpVerifier,
    ) {}

    public function handle(Request $request, Closure $next, string $purpose): Response
    {
        $session = $this->context->session();
        $otpPurpose = OtpPurpose::from($purpose);

        if (! $session || ! $this->stepUpVerifier->hasValidStepUp($session, $otpPurpose)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Fresh 6-digit OTP step-up verification is required before completing this action.',
                    'purpose' => $otpPurpose->value,
                ], 403);
            }

            return redirect()
                ->route('external.step-up.show', ['purpose' => $otpPurpose->value])
                ->with('status', 'Please complete a fresh 6-digit OTP step-up verification before performing this high-stakes action.');
        }

        return $next($request);
    }
}
