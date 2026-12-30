<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Industrial Training Application</title></head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.55; max-width: 640px; margin: 24px auto;">
    <h2 style="color: #1e3a8a; margin-bottom: 4px;">{{ $universityName }} ({{ $shortCode }})</h2>
    <p style="color: #475569; font-size: 13px; margin-top: 0;">{{ $unitName }} — Industrial Training Management System (INTRALink)</p>
    <hr style="border: 0; border-top: 1px solid #cbd5e1; margin: 16px 0;">

    @if($isReminder)
        <p style="background: #fef3c7; border: 1px solid #fcd34d; color: #92400e; padding: 10px 14px; border-radius: 6px; font-size: 13px;">
            <strong>Gentle Reminder:</strong> This is a follow-up notification regarding the pending industrial training application below.
        </p>
    @endif

    <p>Dear <strong>{{ $contact->name }}</strong>,</p>

    <p>
        We are pleased to forward an Industrial Training (INTRA) placement application from
        <strong>{{ $studentUser->name }}</strong> to <strong>{{ $company->name }}</strong>.
        The student's official cover letter PDF is attached to this email for your reference.
    </p>

    <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13px;">
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px; width: 34%;">Reference No</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;"><code>{{ $application->reference_no }}</code></td>
        </tr>
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px;">Student Name</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;">{{ $studentUser->name }}</td>
        </tr>
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px;">Student ID</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;">{{ $student->student_id_no }}</td>
        </tr>
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px;">NRIC</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;">{{ $student->nric }}</td>
        </tr>
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px;">Programme</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;">{{ $programme->name }} ({{ $programme->code }})</td>
        </tr>
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px;">Training Duration</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;">{{ $application->duration_weeks }} weeks ({{ $semester->start_date->format('d M Y') }} – {{ $semester->end_date->format('d M Y') }})</td>
        </tr>
        <tr>
            <th style="text-align: left; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px;">Position Applied</th>
            <td style="border: 1px solid #cbd5e1; padding: 6px 10px;">{{ $opening?->title ?? 'General Company Application' }}</td>
        </tr>
    </table>

    <p>
        A passwordless external account has been prepared for your email (<strong>{{ $contact->email }}</strong>)
        so you may securely <strong>review, approve (offer), or reject</strong> this application online.
        No static password is ever issued or emailed.
    </p>

    <p style="margin: 24px 0;">
        <a href="{{ $signedUrl }}" style="background: #b45309; color: #ffffff; padding: 12px 20px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;">
            Review &amp; Respond to Application (OTP Required)
        </a>
    </p>

    <p style="font-size: 12px; color: #64748b;">
        This secure link expires in <strong>{{ $ttlMinutes }} minutes</strong> and requires a fresh 6-digit Email OTP verification code upon clicking.<br>
        If the link expires before you access it, you can request a fresh link anytime at the Visitor Portal:
        <a href="{{ $visitorUrl }}">{{ $visitorUrl }}</a>
    </p>

    <p style="font-size: 12px; color: #64748b; word-break: break-all;">
        Direct link: {{ $signedUrl }}
    </p>

    <p style="font-size: 11px; color: #94a3b8; margin-top: 24px;">
        Thank you for supporting our undergraduate industrial training programme.<br>
        — {{ $unitName }}, {{ $universityName }} ({{ $shortCode }})
    </p>
</body>
</html>
