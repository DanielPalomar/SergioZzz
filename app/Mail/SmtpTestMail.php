<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SmtpTestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $triggeredBy,
    ) {}

    public function envelope(): Envelope
    {
        $appName = config('app.name', 'Turnoges');

        return new Envelope(
            subject: "Prueba de correo SMTP — {$appName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.smtp-test',
        );
    }
}
