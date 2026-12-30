<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>INTRALink Verification Code</title></head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.5; max-width: 600px; margin: 24px auto;">
    <h2 style="color: #1e3a8a; margin-bottom: 4px;">{{ config('intralink.university_name') }} ({{ config('intralink.university_short_code') }})</h2>
    <p style="color: #475569; font-size: 13px; margin-top: 0;">{{ config('intralink.unit_name') }} — One-Time Verification Code</p>
    <hr style="border: 0; border-top: 1px solid #cbd5e1; margin: 16px 0;">
    <p>Hello <strong>{{ $recipientName }}</strong>,</p>
    <p>Your 6-digit verification code for <strong>{{ $purpose->value }}</strong> is:</p>
    <div style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px; text-align: center; margin: 20px 0;">
        <span style="font-size: 32px; letter-spacing: 8px; font-weight: bold; color: #0f172a; font-family: monospace;">{{ $code }}</span>
    </div>
    <p style="font-size: 12px; color: #64748b;">
        This code expires in <strong>{{ $ttlMinutes }} minutes</strong> and locks after maximum failed attempts. Never share this code with anyone.
    </p>
</body>
</html>
