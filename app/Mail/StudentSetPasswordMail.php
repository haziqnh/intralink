<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentSetPasswordMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly StudentProfile $studentProfile,
        public readonly string $setupUrl,
        public readonly int $expireMinutes = 60,
    ) {}

    public function envelope(): Envelope
    {
        $shortCode = config('intralink.university_short_code');

        return new Envelope(
            subject: "[{$shortCode} INTRALink] Activate Your Student Account — Set Your Password",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.student-set-password',
            with: [
                'universityName' => config('intralink.university_name'),
                'shortCode' => config('intralink.university_short_code'),
                'unitName' => config('intralink.unit_name'),
                'programme' => $this->studentProfile->programme,
                'semester' => $this->studentProfile->semester,
            ],
        );
    }
}
