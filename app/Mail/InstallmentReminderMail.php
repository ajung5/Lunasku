<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class InstallmentReminderMail extends Mailable
{
    public function __construct(public int $days, public string $debtName, public string $platform,
        public int $number, public string $dueDate, public int $amount, public string $scheduleUrl) {}

    public function envelope(): Envelope
    {
        // Do not expose debt names or amounts on lock screens / subject lines.
        return new Envelope(subject: 'LunasKU | Pengingat cicilan H-'.$this->days);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.installment-reminder', text: 'emails.installment-reminder-text');
    }
}
