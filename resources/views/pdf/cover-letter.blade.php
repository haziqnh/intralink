<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>INTRA Cover Letter — {{ $application->reference_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.5; margin: 32px; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 20px; }
        .univ { font-size: 16px; font-weight: bold; color: #1e3a8a; margin: 0; }
        .unit { font-size: 11px; color: #475569; margin: 2px 0 0 0; }
        .meta { margin-bottom: 18px; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .addr { margin-bottom: 16px; }
        .subject { font-weight: bold; text-decoration: underline; margin: 16px 0 12px 0; }
        table.details { width: 100%; border-collapse: collapse; margin: 12px 0 16px 0; }
        table.details th, table.details td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        table.details th { background: #f1f5f9; width: 32%; font-weight: bold; }
        .footer { margin-top: 28px; font-size: 10px; color: #475569; border-top: 1px solid #cbd5e1; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="univ">{{ strtoupper($universityName) }} ({{ $shortCode }})</p>
        <p class="unit">{{ $unitName }} — Industrial Training Management System (INTRALink)</p>
    </div>

    <table class="meta" width="100%">
        <tr>
            <td width="16%"><strong>Our Ref:</strong></td>
            <td>{{ $application->reference_no }}</td>
        </tr>
        <tr>
            <td><strong>Date:</strong></td>
            <td>{{ $issuedDate }}</td>
        </tr>
    </table>

    <div class="addr">
        <strong>{{ $contact->name }}</strong><br>
        {{ $contact->job_title }}<br>
        <strong>{{ $company->name }}</strong><br>
        {{ $company->address_line_1 }}<br>
        @if($company->address_line_2)
            {{ $company->address_line_2 }}<br>
        @endif
        {{ $company->postcode }} {{ $company->city }}, {{ $company->state }}<br>
        Tel: {{ $company->office_tel }} | Email: {{ $contact->email }}
    </div>

    <p>Dear Sir / Madam,</p>

    <p class="subject">APPLICATION FOR INDUSTRIAL TRAINING (INTRA) PLACEMENT — {{ strtoupper($semester->name) }}</p>

    <p>
        We are pleased to introduce the following undergraduate student from
        <strong>{{ $universityName }}</strong> who is required to undergo Industrial Training
        (INTRA) for a duration of <strong>{{ $application->duration_weeks }} weeks</strong>
        as part of the academic requirements for graduation.
    </p>

    <table class="details">
        <tr>
            <th>Full Name</th>
            <td>{{ $user->name }}</td>
        </tr>
        <tr>
            <th>Student ID</th>
            <td>{{ $student->student_id_no }}</td>
        </tr>
        <tr>
            <th>NRIC</th>
            <td>{{ $nric ?? $student->nric }}</td>
        </tr>
        <tr>
            <th>Institute</th>
            <td>{{ $programme->institute->name }}</td>
        </tr>
        <tr>
            <th>Programme</th>
            <td>{{ $programme->name }} ({{ $programme->code }})</td>
        </tr>
        <tr>
            <th>Current CGPA</th>
            <td>{{ number_format((float) $student->cgpa, 2) }}</td>
        </tr>
        <tr>
            <th>Training Duration</th>
            <td>{{ $application->duration_weeks }} Weeks ({{ $semester->start_date->format('d M Y') }} – {{ $semester->end_date->format('d M Y') }})</td>
        </tr>
        @if($application->opening)
        <tr>
            <th>Position Applied</th>
            <td>{{ $application->opening->title }}</td>
        </tr>
        @endif
    </table>

    <p>
        We kindly request your organization's consideration to accept the student for the
        Industrial Training programme. Should your organization agree to host our student,
        please respond via the official INTRALink Online Acceptance link sent to your verified
        corporate email address.
    </p>

    <p>Thank you for your continued support in nurturing future industry talent.</p>

    <p style="margin-top: 22px;">
        Yours faithfully,<br><br>
        <strong>Coordinator, {{ $unitName }}</strong><br>
        {{ $universityName }} ({{ $shortCode }})
    </p>

    <div class="footer">
        This is a computer-generated formal letter issued via INTRALink. No signature is required.
        Intended solely for the authorized recipient organization for Industrial Training placement processing.
    </div>
</body>
</html>
