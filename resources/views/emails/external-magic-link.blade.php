<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>INTRALink Secure Access Link</title></head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.5; max-width: 600px; margin: 24px auto;">
    <h2 style="color: #1e3a8a; margin-bottom: 4px;">{{ config('intralink.university_name') }} ({{ config('intralink.university_short_code') }})</h2>
    <p style="color: #475569; font-size: 13px; margin-top: 0;">{{ config('intralink.unit_name') }} — Zero-Trust External Access</p>
    <hr style="border: 0; border-top: 1px solid #cbd5e1; margin: 16px 0;">
    <p>Hello <strong>{{ $accessToken->contact->name }}</strong>,</p>
    <p>
        You have received a <strong>single-use, passwordless access link</strong> for
        <strong>{{ $accessToken->company->name }}</strong> ({{ $accessToken->action_scope }}).
        No static password is ever issued or emailed.
    </p>
    <p style="margin: 24px 0;">
        <a href="{{ $signedUrl }}" style="background: #b45309; color: #ffffff; padding: 12px 20px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;">
            Open Secure Portal (Verify via OTP)
        </a>
    </p>
    <p style="font-size: 12px; color: #64748b;">
        This link expires in <strong>{{ $ttlMinutes }} minutes</strong> and requires a fresh 6-digit Email OTP verification code upon clicking.<br>
        If the button does not open, copy this link into your browser:<br>
        <span style="word-break: break-all;">{{ $signedUrl }}</span>
    </p>
    <p style="font-size: 11px; color: #94a3b8; margin-top: 24px;">
        If you did not expect this email, please ignore it or notify {{ config('intralink.unit_name') }}.
    </p>
</body>
</html>
