<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationSubmittedToPicMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Application $application,
        public readonly string $signedUrl,
        public readonly int $ttlMinutes,
        private readonly string $coverLetterPdfBytes,
        public readonly bool $isReminder = false,
    ) {}

    public function envelope(): Envelope
    {
        $shortCode = config('intralink.university_short_code');
        $prefix = $this->isReminder ? 'Reminder: ' : '';
        $studentName = $this->application->studentProfile->user->name;

        return new Envelope(
            subject: "[{$shortCode} INTRALink] {$prefix}Industrial Training Application — {$studentName} ({$this->application->reference_no})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.application-submitted-to-pic',
            with: [
                'student' => $this->application->studentProfile,
                'studentUser' => $this->application->studentProfile->user,
                'programme' => $this->application->studentProfile->programme,
                'company' => $this->application->company,
                'contact' => $this->application->contact,
                'semester' => $this->application->semester,
                'opening' => $this->application->opening,
                'universityName' => config('intralink.university_name'),
                'shortCode' => config('intralink.university_short_code'),
                'unitName' => config('intralink.unit_name'),
                'visitorUrl' => route('visitor'),
            ],
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $filename = 'CoverLetter_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $this->application->reference_no).'.pdf';

        return [
            Attachment::fromData(fn () => $this->coverLetterPdfBytes, $filename)
                ->withMime('application/pdf'),
        ];
    }
}
