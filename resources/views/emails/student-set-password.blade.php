<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Set Your INTRALink Password</title></head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.55; max-width: 600px; margin: 24px auto;">
    <h2 style="color: #1e3a8a; margin-bottom: 4px;">{{ $universityName }} ({{ $shortCode }})</h2>
    <p style="color: #475569; font-size: 13px; margin-top: 0;">{{ $unitName }} — Industrial Training Management System (INTRALink)</p>
    <hr style="border: 0; border-top: 1px solid #cbd5e1; margin: 16px 0;">

    <p>Hello <strong>{{ $user->name }}</strong>,</p>

    <p>
        Your student account for <strong>INTRALink</strong> has been created by {{ $unitName }}
        for the upcoming Industrial Training intake:
    </p>

    <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13px;">
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px; width: 34%;">Student ID</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;"><code>{{ $studentProfile->student_id_no }}</code></td>
        </tr>
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px;">Email</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;">{{ $user->email }}</td>
        </tr>
        @if($programme)
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px;">Programme</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;">{{ $programme->name }} ({{ $programme->code }})</td>
        </tr>
        @endif
        @if($semester)
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px;">Semester</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;">{{ $semester->name }}</td>
        </tr>
        @endif
    </table>

    <p>Please click the button below to set your password and activate your portal access:</p>

    <p style="margin: 24px 0;">
        <a href="{{ $setupUrl }}" style="background: #059669; color: #ffffff; padding: 12px 20px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;">
            Set My Password
        </a>
    </p>

    <p style="font-size: 12px; color: #64748b;">
        This link expires in <strong>{{ $expireMinutes }} minutes</strong>.<br>
        If the button does not open, copy this link into your browser:<br>
        <span style="word-break: break-all;">{{ $setupUrl }}</span>
    </p>

    <p style="font-size: 11px; color: #94a3b8; margin-top: 24px;">
        If you did not expect this email, please contact {{ $unitName }}.
    </p>
</body>
</html>
