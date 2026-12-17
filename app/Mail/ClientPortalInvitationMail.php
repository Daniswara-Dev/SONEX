<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClientPortalInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $portalUrl,
        public readonly string $projectTitle,
        public readonly string $clientName,
        public readonly string $freelancerName,
        public readonly int $expiresInDays = 14,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Undangan Portal Proyek — {$this->projectTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-portal-invitation',
        );
    }
}
