<?php

namespace App\Services;

use App\Mail\LogbookTestAlertMail;
use App\Mail\TechIssueFlaggedMail;
use App\Models\TechLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class LogbookNotifier
{
    /**
     * Parses valid, unique recipient email addresses from LOGBOOK_NOTIFY_EMAIL.
     *
     * @return list<string>
     */
    public function getRecipients(): array
    {
        $raw = trim((string) config('toolbox.logbook.notify_email', ''));
        if ($raw === '') {
            return [];
        }

        $valid = [];
        foreach (explode(',', $raw) as $part) {
            $email = trim($part);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $valid[$email] = true;
            }
        }

        return array_keys($valid);
    }

    public function isConfigured(): bool
    {
        return $this->getRecipients() !== [];
    }

    public function getTransportSummary(): string
    {
        $recipients = $this->getRecipients();
        if ($recipients === []) {
            return 'Not configured — set LOGBOOK_NOTIFY_EMAIL in .env to enable automatic alerts.';
        }

        $to = implode(', ', $recipients);
        $mailer = (string) config('mail.default', 'log');

        if ($mailer === 'smtp') {
            $host = (string) config('mail.mailers.smtp.host', '');
            $port = (string) config('mail.mailers.smtp.port', '587');

            return $host !== ''
                ? "SMTP ({$host}:{$port}) → {$to}"
                : "SMTP (host not set) → {$to}";
        }

        return strtoupper($mailer)." → {$to}";
    }

    /**
     * @return array{sent: bool, error: ?string}
     */
    public function sendIssueAlert(TechLog $log): array
    {
        $recipients = $this->getRecipients();
        if ($recipients === []) {
            return ['sent' => false, 'error' => 'LOGBOOK_NOTIFY_EMAIL is not configured.'];
        }

        $trackerUrl = route('admin.logbook.show', ['techLog' => $log->id, 'from' => 'issues']);

        try {
            Mail::to($recipients)->send(new TechIssueFlaggedMail($log, $trackerUrl));

            return ['sent' => true, 'error' => null];
        } catch (Throwable $e) {
            Log::error('TechLogbook issue alert mail failed', [
                'tech_log_id' => $log->id,
                'error' => $e->getMessage(),
            ]);

            return ['sent' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{sent: bool, error: ?string}
     */
    public function sendTestEmail(): array
    {
        $recipients = $this->getRecipients();
        if ($recipients === []) {
            return ['sent' => false, 'error' => 'LOGBOOK_NOTIFY_EMAIL is not configured in .env.'];
        }

        $trackerUrl = route('admin.logbook.index');

        try {
            Mail::to($recipients)->send(new LogbookTestAlertMail($trackerUrl));

            return ['sent' => true, 'error' => null];
        } catch (Throwable $e) {
            Log::error('TechLogbook test mail failed', [
                'error' => $e->getMessage(),
            ]);

            return ['sent' => false, 'error' => $e->getMessage()];
        }
    }
}
