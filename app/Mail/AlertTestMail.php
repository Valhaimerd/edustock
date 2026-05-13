<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AlertTestMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $alertType,
        public readonly string $message,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EduStock '.ucfirst($this->alertType).' Alert Test');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.alert-test');
    }
}
