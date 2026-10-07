<?php

namespace App\Mail;

use App\Models\ApplicationMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicationUpdateMail extends Mailable
{
    public function __construct(public ApplicationMessage $update) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->update->subject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.application-update');
    }
}
