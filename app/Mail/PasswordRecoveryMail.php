<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class PasswordRecoveryMail extends Mailable
{
    public function __construct(public string $resetUrl, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'LunasKU | Reset password akun');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reset-password', text: 'emails.reset-password-text');
    }
}
