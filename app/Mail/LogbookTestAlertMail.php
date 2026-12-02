<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LogbookTestAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $trackerUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[FPCA Tech Toolbox] Test Issue Notification',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.logbook-test-alert',
            text: 'emails.logbook-test-alert-text',
            with: [
                'trackerUrl' => $this->trackerUrl,
                'timestamp' => now()->format('l, M j, Y g:i a T'),
            ],
        );
    }
}
