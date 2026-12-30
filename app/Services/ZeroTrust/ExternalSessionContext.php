<?php

declare(strict_types=1);

namespace App\Services\ZeroTrust;

use App\Models\ExternalSession;
use Illuminate\Support\Facades\Auth;

class ExternalSessionContext
{
    private ?ExternalSession $session = null;

    private bool $resolved = false;

    public function __construct(
        private readonly DeviceFingerprintService $fingerprint
    ) {}

    public function set(?ExternalSession $session): void
    {
        $this->session = $session;
        $this->resolved = true;
    }

    public function session(): ?ExternalSession
    {
        if ($this->session !== null) {
            return $this->session;
        }

        if ($this->resolved) {
            return null;
        }

        $this->resolved = true;

        $user = Auth::guard('external')->user();
        if (! $user) {
            return null;
        }

        $request = request();
        if (! $request->hasSession()) {
            return null;
        }

        $sessionUuid = $request->session()->get('intralink_ext_session_uuid');
        if (! is_string($sessionUuid) || $sessionUuid === '') {
            return null;
        }

        $extSession = ExternalSession::query()
            ->with(['contact', 'company', 'token'])
            ->where('uuid', $sessionUuid)
            ->where('user_id', $user->id)
            ->first();

        if (! $extSession || ! $extSession->isActive()) {
            return null;
        }

        // Preserve Zero-Trust device binding on Livewire AJAX updates
        $rawCookie = $this->fingerprint->extractDeviceCookie($request);
        $currentCookieHash = $rawCookie ? $this->fingerprint->hashDeviceToken($rawCookie) : '';
        if ($currentCookieHash === '' || ! hash_equals($extSession->device_cookie_hash, $currentCookieHash)) {
            return null;
        }

        $currentUaHash = $this->fingerprint->hashUserAgent($request->userAgent());
        if (! hash_equals($extSession->ua_hash, $currentUaHash)) {
            return null;
        }

        if (! $extSession->company?->isVerified() || ! $extSession->contact?->isVerifiedAndActive()) {
            return null;
        }

        $this->session = $extSession;

        return $this->session;
    }

    public function companyId(): ?int
    {
        return $this->session()?->company_id;
    }

    public function contactId(): ?int
    {
        return $this->session()?->contact_id;
    }

    public function sessionUuid(): ?string
    {
        return $this->session()?->uuid;
    }
}
