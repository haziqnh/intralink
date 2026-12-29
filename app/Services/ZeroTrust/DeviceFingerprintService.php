<?php

declare(strict_types=1);

namespace App\Services\ZeroTrust;

use Illuminate\Http\Request;

class DeviceFingerprintService
{
    public function generateDeviceToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function hashDeviceToken(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    public function hashUserAgent(?string $userAgent): string
    {
        $normalized = strtolower(trim((string) $userAgent));

        return hash('sha256', $normalized !== '' ? $normalized : 'unknown');
    }

    /**
     * Localhost-safe IP normalization so Windows browsers switching between
     * 127.0.0.1 and ::1 loopback addresses do not false-fail demos.
     */
    public function normalizeIp(?string $ip): string
    {
        $value = trim((string) $ip);

        if (in_array($value, ['127.0.0.1', '::1', 'localhost'], true)) {
            return 'loopback';
        }

        return $value !== '' ? $value : 'unknown';
    }

    public function ipMatches(?string $recordedIp, ?string $currentIp): bool
    {
        return $this->normalizeIp($recordedIp) === $this->normalizeIp($currentIp);
    }

    public function cookieName(): string
    {
        return (string) config('intralink.security.device_cookie_name', 'intralink_ext_device');
    }

    public function extractDeviceCookie(Request $request): ?string
    {
        $val = $request->cookie($this->cookieName());

        return is_string($val) && $val !== '' ? $val : null;
    }
}
