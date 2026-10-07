<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicantAccessMail extends Mailable
{
    public function __construct(public string $accessUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your Surface College applicant sign-in link');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.applicant-access');
    }
}
