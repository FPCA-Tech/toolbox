<?php

namespace App\Mail;

use App\Models\TechLog;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TechIssueFlaggedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly TechLog $log,
        public readonly string $trackerUrl,
    ) {}

    public function envelope(): Envelope
    {
        $severity = strtoupper((string) ($this->log->severity ?: 'normal'));
        $dateFormatted = $this->log->service_date->format('D, M j, Y');

        return new Envelope(
            subject: sprintf(
                '[FPCA Tech Issue] [%s] %s — %s (%s)',
                $severity,
                $this->log->service_label,
                $this->log->post_label,
                $dateFormatted,
            ),
        );
    }

    public function content(): Content
    {
        $severity = strtolower((string) ($this->log->severity ?: 'normal'));
        [$badgeBg, $badgeFg] = match ($severity) {
            'urgent' => ['#fee2e2', '#991b1b'],
            'low' => ['#f1f5f9', '#475569'],
            default => ['#fef3c7', '#92400e'],
        };

        return new Content(
            view: 'emails.tech-issue-flagged',
            text: 'emails.tech-issue-flagged-text',
            with: [
                'log' => $this->log,
                'trackerUrl' => $this->trackerUrl,
                'severityLabel' => strtoupper($severity),
                'badgeBg' => $badgeBg,
                'badgeFg' => $badgeFg,
                'dateFormatted' => $this->log->service_date->format('D, M j, Y'),
                'outcomeLabel' => $this->log->outcome === 'bad' ? 'Had Issues / Rough' : 'Went Well',
            ],
        );
    }
}
