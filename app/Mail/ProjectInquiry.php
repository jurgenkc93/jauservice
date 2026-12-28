<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ProjectInquiry extends Mailable
{
    public function __construct(
        public readonly string $visitorName,
        public readonly string $visitorEmail,
        public readonly string $projectDescription,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: [new Address($this->visitorEmail, $this->visitorName)],
            subject: '[JauService] Nueva solicitud de proyecto - '.$this->visitorName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.project-inquiry',
            text: 'mail.project-inquiry-text',
            with: ['receivedAt' => now('America/Mexico_City')->format('d/m/Y H:i')],
        );
    }
}
