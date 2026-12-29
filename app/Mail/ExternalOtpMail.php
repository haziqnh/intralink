<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\OtpPurpose;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExternalOtpMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $code,
        public readonly OtpPurpose $purpose,
        public readonly int $ttlMinutes,
    ) {}

    public function envelope(): Envelope
    {
        $shortCode = config('intralink.university_short_code');
        $label = match ($this->purpose) {
            OtpPurpose::LoginMfa => 'Login Verification Code',
            OtpPurpose::StepUpAcceptance => 'Step-Up OTP: Offer Response',
            OtpPurpose::StepUpEvaluation => 'Step-Up OTP: Evaluation Submission',
            OtpPurpose::StepUpAmendment => 'Step-Up OTP: Amendment Request',
        };

        return new Envelope(
            subject: "[{$shortCode} INTRALink] {$label} ({$this->ttlMinutes}-Min Expiry)",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.external-otp',
        );
    }
}
