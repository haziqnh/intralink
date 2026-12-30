<?php

declare(strict_types=1);

namespace App\Http\Controllers\External;

use App\Actions\ZeroTrust\IssueStepUpOtpAction;
use App\Actions\ZeroTrust\VerifyStepUpOtpAction;
use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Models\ExternalSession;
use App\Models\OtpChallenge;
use App\Services\ZeroTrust\ExternalSessionContext;
use App\Services\ZeroTrust\PendingStepUpActionService;
use Filament\Notifications\Notification;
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
        PendingStepUpActionService $pendingActions,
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
        $pending = $pendingActions->getForPurpose($otpPurpose);
        $returnTo = $this->resolveReturnPath($request, $session, $pending['return_to'] ?? null);

        return view('external.step-up-modal', [
            'challenge' => $challenge,
            'purpose' => $otpPurpose,
            'returnTo' => $returnTo,
            'pendingSummary' => isset($pending['summary']) ? (string) $pending['summary'] : null,
        ]);
    }

    public function verify(
        Request $request,
        OtpChallenge $challenge,
        ExternalSessionContext $context,
        VerifyStepUpOtpAction $verifier,
        PendingStepUpActionService $pendingActions,
    ): RedirectResponse {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
            'return_to' => ['nullable', 'string', 'max:255'],
        ]);

        $session = $context->session();
        if (! $session) {
            return redirect()->route('visitor');
        }

        try {
            $verifiedSession = $verifier->execute($session, $challenge, (string) $data['code']);
            $pending = $pendingActions->getForPurpose($challenge->purpose);
            $target = $this->sanitizeReturnPath($pending['return_to'] ?? ($data['return_to'] ?? null))
                ?? $this->defaultPanelPath($session);

            // Clear any stale pre-redirect notifications
            $request->session()->forget('filament.notifications');

            try {
                $outcome = $pendingActions->executeIfMatches($challenge->purpose, $verifiedSession, $verifiedSession->user);
            } catch (Throwable $e) {
                Notification::make()
                    ->title('Step-Up Verified, Action Failed')
                    ->body($e->getMessage())
                    ->danger()
                    ->persistent()
                    ->send();

                return redirect()->to($target);
            }

            if ($outcome !== null) {
                $notification = Notification::make()
                    ->title($outcome['title'])
                    ->body($outcome['body']);

                match ($outcome['color']) {
                    'warning' => $notification->warning(),
                    'danger' => $notification->danger(),
                    default => $notification->success(),
                };

                $notification->send();
            } else {
                Notification::make()
                    ->title('Step-Up OTP Verified')
                    ->body("Verified for {$challenge->purpose->value} (valid for 5 minutes). Please submit your action again to complete it.")
                    ->success()
                    ->send();
            }

            return redirect()->to($target);
        } catch (Throwable $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }
    }

    private function resolveReturnPath(Request $request, ExternalSession $session, mixed $pendingReturn): string
    {
        $fromPending = $this->sanitizeReturnPath($pendingReturn);
        if ($fromPending !== null) {
            return $fromPending;
        }

        $fromQuery = $this->sanitizeReturnPath($request->query('return_to'));
        if ($fromQuery !== null) {
            return $fromQuery;
        }

        $previous = url()->previous();
        $parsedPath = parse_url($previous, PHP_URL_PATH);
        $parsedQuery = parse_url($previous, PHP_URL_QUERY);
        $candidate = is_string($parsedPath)
            ? $parsedPath.($parsedQuery ? '?'.$parsedQuery : '')
            : null;

        return $this->sanitizeReturnPath($candidate) ?? $this->defaultPanelPath($session);
    }

    private function sanitizeReturnPath(mixed $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '' || ! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return null;
        }

        if (str_starts_with($trimmed, '/hr') || str_starts_with($trimmed, '/supervisor')) {
            return $trimmed;
        }

        return null;
    }

    private function defaultPanelPath(ExternalSession $session): string
    {
        return $session->token->role_scope === 'company_hr' ? '/hr' : '/supervisor';
    }
}
