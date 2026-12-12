<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClientNegotiationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{title: string, description: string, quantity: float, estimated_hours: float, hourly_rate: int, complexity_multiplier: float, subtotal: int}>  $items
     */
    public function __construct(
        public string $recipient,
        public string $subjectLine,
        public string $bodyText,
        public string $invoicePath,
        public string $invoiceNumber,
        public string $clientName,
        public string $projectTitle,
        public string $freelancerName,
        public string $freelancerEmail,
        public array $items,
        public int $finalFee,
        public string $notes = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-negotiation',
            with: [
                'recipient' => $this->recipient,
                'bodyText' => $this->bodyText,
                'invoiceNumber' => $this->invoiceNumber,
                'clientName' => $this->clientName,
                'projectTitle' => $this->projectTitle,
                'freelancerName' => $this->freelancerName,
                'freelancerEmail' => $this->freelancerEmail,
                'items' => $this->items,
                'finalFee' => $this->finalFee,
                'notes' => $this->notes,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if ($this->invoicePath === '') {
            return [];
        }

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '-', $this->invoiceNumber ?: 'invoice') ?: 'invoice';

        return [
            Attachment::fromStorageDisk(
                (string) config('sonex.storage.invoices_disk', 'local'),
                $this->invoicePath
            )
                ->as($filename.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
