<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class FamilyInvitation extends Mailable
{
    public function __construct(
        public readonly string $treeName,
        public readonly string $invitee,
        public readonly string $invitationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Invitación al árbol familiar');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.family-invitation');
    }
}
