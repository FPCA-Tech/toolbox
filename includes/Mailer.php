<?php
// includes/Mailer.php

require_once __DIR__ . '/TechLogbookRepository.php';

class Mailer
{
  /**
   * Returns parsed list of recipient emails from LOGBOOK_NOTIFY_EMAIL.
   */
  public static function getNotifyRecipients(): array
  {
    $raw = defined('LOGBOOK_NOTIFY_EMAIL') ? LOGBOOK_NOTIFY_EMAIL : '';
    if ($raw === '') {
      return [];
    }

    $parts = array_map('trim', explode(',', $raw));
    $valid = [];
    foreach ($parts as $email) {
      if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $valid[] = $email;
      }
    }
    return array_values(array_unique($valid));
  }

  public static function isConfigured(): bool
  {
    return !empty(self::getNotifyRecipients());
  }

  public static function getTransportSummary(): string
  {
    $recipients = self::getNotifyRecipients();
    if (empty($recipients)) {
      return 'Not configured — set LOGBOOK_NOTIFY_EMAIL in .env to enable automatic alerts.';
    }
    $to = implode(', ', $recipients);
    $smtpHost = defined('SMTP_HOST') ? SMTP_HOST : '';
    $smtpPort = defined('SMTP_PORT') ? SMTP_PORT : 587;
    if ($smtpHost !== '') {
      return "SMTP ({$smtpHost}:{$smtpPort}) → {$to}";
    }
    return "PHP mail() → {$to}";
  }

  /**
   * Sends an issue alert email for a flagged log entry.
   * Returns ['sent' => bool, 'error' => ?string].
   */
  public static function sendIssueAlert(array $log, string $trackerUrl): array
  {
    $recipients = self::getNotifyRecipients();
    if (empty($recipients)) {
      return ['sent' => false, 'error' => 'LOGBOOK_NOTIFY_EMAIL is not configured.'];
    }

    $serviceLabel = TechLogbookRepository::getServiceLabel((string) $log['service_key']);
    $postLabel = TechLogbookRepository::getPostLabel((string) $log['service_key'], (string) $log['tech_post']);
    $severity = strtoupper((string) ($log['severity'] ?? 'normal'));
    $dateFormatted = date('D, M j, Y', strtotime((string) $log['service_date']));
    $outcomeLabel = ($log['outcome'] ?? 'good') === 'bad' ? 'Had Issues / Rough' : 'Went Well';

    $subject = sprintf(
      '[FPCA Tech Issue] [%s] %s — %s (%s)',
      $severity,
      TechLogbookRepository::getServiceLabel((string) $log['service_key'], true),
      $postLabel,
      $dateFormatted
    );

    $htmlBody = self::buildIssueHtmlEmail($log, $serviceLabel, $postLabel, $dateFormatted, $outcomeLabel, $trackerUrl);
    $textBody = self::buildIssueTextEmail($log, $serviceLabel, $postLabel, $dateFormatted, $outcomeLabel, $trackerUrl);
    return self::send($recipients, $subject, $htmlBody, $textBody);
  }

  /**
   * Sends a test notification email from the admin dashboard.
   */
  public static function sendTestEmail(string $trackerUrl): array
  {
    $recipients = self::getNotifyRecipients();
    if (empty($recipients)) {
      return ['sent' => false, 'error' => 'LOGBOOK_NOTIFY_EMAIL is not configured in .env.'];
    }

    $subject = '[FPCA Tech Toolbox] Test Issue Notification';
    $safeUrl = htmlspecialchars($trackerUrl, ENT_QUOTES, 'UTF-8');
    $timestamp = date('l, M j, Y g:i a T');

    $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="en">
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f8fafc; color:#0f172a; padding:24px;">
  <div style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:24px;">
    <h2 style="margin:0 0 8px 0; font-size:18px; color:#0f172a;">FPCA Tech Logbook — Test Notification</h2>
    <p style="margin:0 0 16px 0; font-size:14px; color:#475569;">
      Your issue alert email configuration is working properly. Sent at {$timestamp}.
    </p>
    <a href="{$safeUrl}" style="display:inline-block; background:#111827; color:#ffffff; text-decoration:none; font-weight:600; font-size:13px; padding:10px 16px; border-radius:8px;">
      Open Issue Tracker
    </a>
  </div>
</body>
</html>
HTML;

    $textBody = "FPCA Tech Logbook — Test Notification\n\n"
      . "Your issue alert email configuration is working properly.\n"
      . "Sent at: {$timestamp}\n\n"
      . "Open Issue Tracker: {$trackerUrl}\n";

    return self::send($recipients, $subject, $htmlBody, $textBody);
  }

  private static function buildIssueTextEmail(
    array $log,
    string $serviceLabel,
    string $postLabel,
    string $dateFormatted,
    string $outcomeLabel,
    string $trackerUrl
  ): string {
    $severity = strtoupper((string) ($log['severity'] ?? 'normal'));
    $summary = (string) ($log['issue_summary'] ?? 'Flagged Issue');
    $volunteer = (string) ($log['volunteer_name'] ?? 'Volunteer');
    $notes = (string) ($log['notes'] ?? '');
    $issueId = (int) ($log['id'] ?? 0);

    return <<<TEXT
FPCA Tech Team Logbook — New Tech Issue Flagged (#{$issueId})

Severity: {$severity}
Summary: {$summary}

Location: {$serviceLabel}
Date: {$dateFormatted}
Area: {$postLabel}
Reported By: {$volunteer}
Outcome: {$outcomeLabel}

Volunteer Notes:
{$notes}

Manage Issue in Toolbox:
{$trackerUrl}
TEXT;
  }

  private static function buildIssueHtmlEmail(
    array $log,
    string $serviceLabel,
    string $postLabel,
    string $dateFormatted,
    string $outcomeLabel,
    string $trackerUrl
  ): string {
    $e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

    $severity = strtolower((string) ($log['severity'] ?? 'normal'));
    $badgeBg = $severity === 'urgent' ? '#fee2e2' : ($severity === 'low' ? '#f1f5f9' : '#fef3c7');
    $badgeFg = $severity === 'urgent' ? '#991b1b' : ($severity === 'low' ? '#475569' : '#92400e');
    $severityLabel = strtoupper($severity);

    $summary = $e((string) ($log['issue_summary'] ?? 'Flagged Issue'));
    $volunteer = $e((string) ($log['volunteer_name'] ?? 'Volunteer'));
    $notesHtml = nl2br($e((string) ($log['notes'] ?? '')));
    $safeUrl = $e($trackerUrl);
    $issueId = (int) ($log['id'] ?? 0);

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f8fafc; color:#0f172a; padding:24px; margin:0;">
  <div style="max-width:600px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden;">
    <div style="background:#111827; color:#ffffff; padding:18px 24px;">
      <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.08em; color:#94a3b8; font-weight:700;">FPCA Tech Team Logbook</div>
      <h1 style="margin:4px 0 0 0; font-size:18px; font-weight:700;">New Tech Issue Flagged (#{$issueId})</h1>
    </div>
    <div style="padding:24px;">
      <div style="margin-bottom:16px;">
        <span style="display:inline-block; background:{$badgeBg}; color:{$badgeFg}; font-size:11px; font-weight:700; padding:4px 10px; border-radius:999px; letter-spacing:0.04em;">
          SEVERITY: {$severityLabel}
        </span>
      </div>

      <h2 style="margin:0 0 16px 0; font-size:16px; color:#0f172a;">{$summary}</h2>

      <table style="width:100%; border-collapse:collapse; font-size:13px; margin-bottom:18px;">
        <tr>
          <td style="padding:6px 0; color:#64748b; width:130px; font-weight:600;">Location:</td>
          <td style="padding:6px 0; color:#0f172a; font-weight:600;">{$e($serviceLabel)}</td>
        </tr>
        <tr>
          <td style="padding:6px 0; color:#64748b; font-weight:600;">Date:</td>
          <td style="padding:6px 0; color:#0f172a;">{$e($dateFormatted)}</td>
        </tr>
        <tr>
          <td style="padding:6px 0; color:#64748b; font-weight:600;">Area:</td>
          <td style="padding:6px 0; color:#0f172a; font-weight:600;">{$e($postLabel)}</td>
        </tr>
        <tr>
          <td style="padding:6px 0; color:#64748b; font-weight:600;">Reported By:</td>
          <td style="padding:6px 0; color:#0f172a;">{$volunteer}</td>
        </tr>
        <tr>
          <td style="padding:6px 0; color:#64748b; font-weight:600;">Outcome:</td>
          <td style="padding:6px 0; color:#0f172a;">{$e($outcomeLabel)}</td>
        </tr>
      </table>

      <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin-bottom:20px;">
        <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.05em; color:#64748b; font-weight:700; margin-bottom:6px;">Volunteer Notes</div>
        <div style="font-size:14px; line-height:1.5; color:#1e293b;">{$notesHtml}</div>
      </div>

      <a href="{$safeUrl}" style="display:inline-block; background:#2563eb; color:#ffffff; text-decoration:none; font-weight:600; font-size:14px; padding:10px 18px; border-radius:8px;">
        Manage Issue in Toolbox &rarr;
      </a>
    </div>
  </div>
</body>
</html>
HTML;
  }

  public static function send(array $recipients, string $subject, string $htmlBody, ?string $textBody = null): array
  {
    $cleanSubject = self::sanitizeHeader($subject);
    $fromEmail = defined('MAIL_FROM') && filter_var(MAIL_FROM, FILTER_VALIDATE_EMAIL)
      ? MAIL_FROM
      : $recipients[0];
    $fromName = self::sanitizeHeader(defined('MAIL_FROM_NAME') && MAIL_FROM_NAME !== '' ? MAIL_FROM_NAME : 'FPCA Tech Toolbox');
    $plainText = $textBody !== null ? $textBody : self::htmlToPlainText($htmlBody);

    $smtpHost = defined('SMTP_HOST') ? SMTP_HOST : '';
    if ($smtpHost !== '') {
      return self::sendViaSmtp($recipients, $fromEmail, $fromName, $cleanSubject, $htmlBody, $plainText);
    }

    return self::sendViaPhpMail($recipients, $fromEmail, $fromName, $cleanSubject, $htmlBody, $plainText);
  }

  private static function sendViaPhpMail(
    array $recipients,
    string $fromEmail,
    string $fromName,
    string $subject,
    string $htmlBody,
    string $textBody
  ): array {
    $to = implode(', ', $recipients);
    $boundary = '=_Part_' . bin2hex(random_bytes(12));
    $headers = [
      'MIME-Version: 1.0',
      'From: ' . self::formatAddress($fromEmail, $fromName),
      'Reply-To: ' . self::sanitizeHeader($fromEmail),
      'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
      'X-Mailer: FPCA-Tech-Toolbox',
    ];

    $body = self::buildMultipartBody($htmlBody, $textBody, $boundary);
    $extraParams = filter_var($fromEmail, FILTER_VALIDATE_EMAIL) ? '-f' . $fromEmail : '';
    $ok = $extraParams !== ''
      ? @mail($to, self::encodeHeader($subject), $body, implode("\r\n", $headers), $extraParams)
      : @mail($to, self::encodeHeader($subject), $body, implode("\r\n", $headers));
    if (!$ok) {
      $lastErr = error_get_last()['message'] ?? 'PHP mail() returned false';
      error_log('TechLogbook Mailer (mail) failed: ' . $lastErr);
      return ['sent' => false, 'error' => $lastErr];
    }
    return ['sent' => true, 'error' => null];
  }

  private static function sendViaSmtp(
    array $recipients,
    string $fromEmail,
    string $fromName,
    string $subject,
    string $htmlBody,
    string $textBody
  ): array {
    $host = SMTP_HOST;
    $port = defined('SMTP_PORT') && SMTP_PORT > 0 ? SMTP_PORT : 587;
    $encryption = defined('SMTP_ENCRYPTION') ? SMTP_ENCRYPTION : 'tls';
    $user = defined('SMTP_USER') ? SMTP_USER : '';
    $pass = defined('SMTP_PASS') ? SMTP_PASS : '';

    $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $context = stream_context_create([
      'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
      ],
    ]);

    $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
      $msg = "SMTP connect failed ({$errno}): {$errstr}";
      error_log('TechLogbook Mailer: ' . $msg);
      return ['sent' => false, 'error' => $msg];
    }

    stream_set_timeout($socket, 15);

    try {
      self::smtpExpect($socket, [220]);

      $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
      $ehloHost = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) $ehloHost) ?: 'localhost';
      self::smtpCommand($socket, "EHLO {$ehloHost}", [250]);

      if ($encryption === 'tls') {
        self::smtpCommand($socket, 'STARTTLS', [220]);
        $cryptoOk = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if (!$cryptoOk) {
          throw new RuntimeException('SMTP STARTTLS negotiation failed.');
        }
        self::smtpCommand($socket, "EHLO {$ehloHost}", [250]);
      }

      if ($user !== '') {
        self::smtpCommand($socket, 'AUTH LOGIN', [334]);
        self::smtpCommand($socket, base64_encode($user), [334]);
        self::smtpCommand($socket, base64_encode($pass), [235]);
      }

      self::smtpCommand($socket, "MAIL FROM:<{$fromEmail}>", [250]);
      foreach ($recipients as $rcpt) {
        self::smtpCommand($socket, "RCPT TO:<{$rcpt}>", [250, 251]);
      }

      self::smtpCommand($socket, 'DATA', [354]);

      $rawMessage = self::buildSmtpPayload($recipients, $fromEmail, $fromName, $subject, $htmlBody, $textBody);
      // Dot-stuff lines starting with '.' per RFC 5321
      $rawMessage = preg_replace('/^\./m', '..', $rawMessage);
      fwrite($socket, $rawMessage . "\r\n.\r\n");
      self::smtpExpect($socket, [250]);

      @fwrite($socket, "QUIT\r\n");
      fclose($socket);
      return ['sent' => true, 'error' => null];
    } catch (Throwable $e) {
      @fclose($socket);
      error_log('TechLogbook Mailer (SMTP) failed: ' . $e->getMessage());
      return ['sent' => false, 'error' => $e->getMessage()];
    }
  }

  public static function buildSmtpPayload(
    array $recipients,
    string $fromEmail,
    string $fromName,
    string $subject,
    string $htmlBody,
    ?string $textBody = null
  ): string {
    $toHeader = implode(', ', $recipients);
    $dateHeader = date('r');
    $cleanFromEmail = self::sanitizeHeader($fromEmail);
    $messageId = sprintf('<%s.%s@%s>', bin2hex(random_bytes(8)), time(), explode('@', $cleanFromEmail)[1] ?? 'localhost');
    $boundary = '=_Part_' . bin2hex(random_bytes(12));
    $plainText = $textBody !== null ? $textBody : self::htmlToPlainText($htmlBody);

    $headers = [
      'Date: ' . $dateHeader,
      'From: ' . self::formatAddress($cleanFromEmail, self::sanitizeHeader($fromName)),
      'Reply-To: ' . $cleanFromEmail,
      'To: ' . self::sanitizeHeader($toHeader),
      'Subject: ' . self::encodeHeader(self::sanitizeHeader($subject)),
      'Message-ID: ' . $messageId,
      'MIME-Version: 1.0',
      'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];

    return implode("\r\n", $headers) . "\r\n\r\n" . self::buildMultipartBody($htmlBody, $plainText, $boundary);
  }

  private static function buildMultipartBody(string $htmlBody, string $textBody, string $boundary): string
  {
    $encodedText = rtrim(chunk_split(base64_encode($textBody), 76, "\r\n"));
    $encodedHtml = rtrim(chunk_split(base64_encode($htmlBody), 76, "\r\n"));

    $parts = [
      "--{$boundary}",
      'Content-Type: text/plain; charset=UTF-8',
      'Content-Transfer-Encoding: base64',
      '',
      $encodedText,
      "--{$boundary}",
      'Content-Type: text/html; charset=UTF-8',
      'Content-Transfer-Encoding: base64',
      '',
      $encodedHtml,
      "--{$boundary}--",
    ];

    return implode("\r\n", $parts);
  }

  private static function htmlToPlainText(string $html): string
  {
    $text = preg_replace('/<(br|\/p|\/div|\/tr|\/h[1-6]|\/li)\b[^>]*>/i', "\n", $html) ?? $html;
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;
    $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
    return trim($text);
  }

  private static function smtpCommand($socket, string $command, array $expectedCodes): string
  {
    fwrite($socket, $command . "\r\n");
    return self::smtpExpect($socket, $expectedCodes);
  }

  private static function smtpExpect($socket, array $expectedCodes): string
  {
    $response = '';
    $code = 0;
    while (($line = fgets($socket, 2048)) !== false) {
      $response .= $line;
      if (preg_match('/^(\d{3})([ -])/', $line, $m)) {
        $code = (int) $m[1];
        if ($m[2] === ' ') {
          break;
        }
      } else {
        break;
      }
    }

    if (!in_array($code, $expectedCodes, true)) {
      throw new RuntimeException('SMTP error (' . $code . '): ' . trim($response));
    }
    return $response;
  }

  private static function sanitizeHeader(string $value): string
  {
    return trim(str_replace(["\r", "\n"], ' ', $value));
  }

  private static function encodeHeader(string $value): string
  {
    if (preg_match('/[^\x20-\x7E]/', $value)) {
      return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
    return $value;
  }

  private static function formatAddress(string $email, string $name): string
  {
    if ($name === '') {
      return $email;
    }
    $cleanName = str_replace('"', '', $name);
    if (preg_match('/[^\x20-\x7E]/', $cleanName)) {
      return self::encodeHeader($cleanName) . " <{$email}>";
    }
    return "\"{$cleanName}\" <{$email}>";
  }
}
