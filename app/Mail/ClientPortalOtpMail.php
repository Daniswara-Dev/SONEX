<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClientPortalOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $code,
        public readonly string $projectTitle,
        public readonly string $clientName,
        public readonly string $freelancerName,
        public readonly int $expiresInMinutes = 10,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[{$this->code}] Kode Verifikasi Portal Proyek — {$this->projectTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-portal-otp',
        );
    }
}
