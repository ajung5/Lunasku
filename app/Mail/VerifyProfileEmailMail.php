<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class VerifyProfileEmailMail extends Mailable
{
    public function __construct(public string $verifyUrl, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'LunasKU | Verifikasi alamat email baru');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.verify-profile-email', text: 'emails.verify-profile-email-text');
    }
}
