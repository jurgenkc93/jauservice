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
            replyTo: [new Address($this->visitorEmail, $this->visitorName)],
            subject: 'Nueva consulta de proyecto desde JauService',
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.project-inquiry');
    }
}
