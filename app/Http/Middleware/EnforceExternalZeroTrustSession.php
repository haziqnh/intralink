<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\ExternalSession;
use App\Services\Audit\HashChainedAuditService;
use App\Services\ZeroTrust\DeviceFingerprintService;
use App\Services\ZeroTrust\ExternalSessionContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceExternalZeroTrustSession
{
    public function __construct(
        private readonly ExternalSessionContext $context,
        private readonly DeviceFingerprintService $fingerprint,
        private readonly HashChainedAuditService $audit,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('external')->user();
        if (! $user) {
            return redirect()->route('visitor');
        }

        $sessionUuid = $request->session()->get('intralink_ext_session_uuid');
        if (! is_string($sessionUuid) || $sessionUuid === '') {
            return $this->terminateExternalSession($request, null, 'Missing Zero-Trust external session binding.');
        }

        $extSession = ExternalSession::query()
            ->with(['contact', 'company'])
            ->where('uuid', $sessionUuid)
            ->where('user_id', $user->id)
            ->first();

        if (! $extSession) {
            return $this->terminateExternalSession($request, null, 'External session record not found.');
        }

        if ($extSession->revoked_at !== null) {
            return $this->terminateExternalSession($request, $extSession, 'This session was revoked by Unit INTRA or Company HR.');
        }

        if ($extSession->absolute_expires_at->isPast()) {
            return $this->terminateExternalSession($request, $extSession, 'Your 4-hour maximum session lifetime has expired. Request a new magic link.');
        }

        if ($extSession->idle_expires_at->isPast()) {
            return $this->terminateExternalSession($request, $extSession, 'Your session expired after 30 minutes of inactivity. Request a new magic link.');
        }

        // Device cookie + User-Agent hash binding
        $rawCookie = $this->fingerprint->extractDeviceCookie($request);
        $currentCookieHash = $rawCookie ? $this->fingerprint->hashDeviceToken($rawCookie) : '';
        if ($currentCookieHash === '' || ! hash_equals($extSession->device_cookie_hash, $currentCookieHash)) {
            return $this->terminateExternalSession($request, $extSession, 'Device binding verification failed (possible session replay).', revokeRow: true);
        }

        $currentUaHash = $this->fingerprint->hashUserAgent($request->userAgent());
        if (! hash_equals($extSession->ua_hash, $currentUaHash)) {
            return $this->terminateExternalSession($request, $extSession, 'Browser fingerprint mismatch detected.', revokeRow: true);
        }

        // Contact/company still active & verified
        if (! $extSession->company->isVerified() || ! $extSession->contact->isVerifiedAndActive()) {
            return $this->terminateExternalSession($request, $extSession, 'Your corporate contact verification is no longer active.', revokeRow: true);
        }

        // Localhost-safe loopback IP check
        $currentIp = (string) ($request->ip() ?? '127.0.0.1');
        if (! $this->fingerprint->ipMatches($extSession->last_ip, $currentIp)) {
            $this->audit->record(
                eventType: 'external_session.ip_changed',
                subjectType: 'ExternalSession',
                subjectId: $extSession->id,
                before: ['last_ip' => $extSession->last_ip],
                after: ['current_ip' => $currentIp],
                actor: $user,
                actorIp: $currentIp,
            );

            if (config('intralink.security.strict_ip_binding')) {
                return $this->terminateExternalSession($request, $extSession, 'Network IP address changed under strict binding policy.', revokeRow: true);
            }
        }

        // Slide idle window (+30m), never exceeding absolute_expires_at
        $idleMinutes = (int) config('intralink.security.external_idle_timeout_minutes', 30);
        $newIdle = now()->addMinutes($idleMinutes);
        if ($newIdle->greaterThan($extSession->absolute_expires_at)) {
            $newIdle = $extSession->absolute_expires_at;
        }

        $extSession->forceFill([
            'last_ip' => $currentIp,
            'last_activity_at' => now(),
            'idle_expires_at' => $newIdle,
        ])->saveQuietly();

        $this->context->set($extSession);

        return $next($request);
    }

    private function terminateExternalSession(Request $request, ?ExternalSession $extSession, string $reason, bool $revokeRow = false): Response
    {
        if ($extSession && $revokeRow && $extSession->revoked_at === null) {
            $extSession->forceFill([
                'revoked_at' => now(),
                'revoke_reason' => $reason,
            ])->saveQuietly();
        }

        if ($extSession) {
            $this->audit->record(
                eventType: 'external_session.terminated',
                subjectType: 'ExternalSession',
                subjectId: $extSession->id,
                after: ['session_uuid' => $extSession->uuid],
                reason: $reason,
                actor: $extSession->user,
            );
        }

        $this->context->set(null);
        Auth::guard('external')->logout();
        $request->session()->forget('intralink_ext_session_uuid');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => $reason], 401);
        }

        return redirect()
            ->route('external.session-revoked')
            ->with('status', $reason);
    }
}
