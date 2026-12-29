<?php

declare(strict_types=1);

namespace App\Services\Audit;

class AuditRedactor
{
    /** @var list<string> */
    private const FORBIDDEN_KEYS = [
        'password',
        'password_confirmation',
        'nric',
        'nric_raw',
        'nric_encrypted',
        'nric_blind_index',
        'token',
        'raw_token',
        'token_hash',
        'otp',
        'code',
        'code_hash',
        'secret',
        'secret_encrypted',
        'recovery_codes_encrypted',
        'wrapped_dek',
        'device_cookie',
        'remember_token',
    ];

    /**
     * Recursively scrubs forbidden secret/PII keys before persistence or hashing.
     *
     * @param  array<array-key, mixed>|null  $data
     * @return array<array-key, mixed>|null
     */
    public static function redact(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $redacted = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::FORBIDDEN_KEYS, true)) {
                $redacted[$key] = '[REDACTED]';

                continue;
            }

            $redacted[$key] = is_array($value) ? self::redact($value) : $value;
        }

        return $redacted;
    }
}
