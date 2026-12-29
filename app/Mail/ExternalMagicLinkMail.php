<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ExternalAccessToken;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExternalMagicLinkMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly ExternalAccessToken $accessToken,
        public readonly string $signedUrl,
        public readonly int $ttlMinutes,
    ) {}

    public function envelope(): Envelope
    {
        $shortCode = config('intralink.university_short_code');

        return new Envelope(
            subject: "[{$shortCode} INTRALink] Secure Passwordless Access Link ({$this->ttlMinutes}-Min Expiry)",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.external-magic-link',
        );
    }
}
