<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Logger;

/**
 * Raw-socket SMTP client: AUTH LOGIN/PLAIN, STARTTLS/SSL, no dependencies.
 * Falls back to PHP's mail() only if explicitly enabled in settings.
 */
final class Mailer
{
    private array $transcript = [];

    public function __construct(private SettingsService $settings, private Logger $logger)
    {
    }

    public function isConfigured(): bool
    {
        $cfg = $this->settings->smtp();
        return $cfg['enabled'] && $cfg['host'] !== '' && $cfg['from_email'] !== '';
    }

    public function send(string $toEmail, string $toName, string $subject, string $html, string $text): bool
    {
        $cfg = $this->settings->smtp();

        if (!$cfg['enabled']) {
            if ((bool) $this->settings->get('mail.fallback_to_php_mail', false)) {
                return $this->sendViaPhpMail($toEmail, $subject, $html);
            }
            $this->logger->warning('Mailer: SMTP disabled, message dropped', ['to' => $toEmail, 'subject' => $subject]);
            return false;
        }

        try {
            $this->deliver($cfg, $toEmail, $toName, $subject, $html, $text);
            return true;
        } catch (\Throwable $e) {
            $this->logger->error('Mailer send failed', ['to' => $toEmail, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public function test(string $toEmail): array
    {
        $this->transcript = [];
        $cfg = $this->settings->smtp();

        if (!$cfg['host'] || !$cfg['from_email']) {
            return ['ok' => false, 'log' => "Host or From address not configured.\n"];
        }

        try {
            $this->deliver(
                $cfg,
                $toEmail,
                $toEmail,
                '[' . ($this->settings->get('app.name', 'Joseph')) . '] Test email',
                '<p>This is a test email from Joseph. If you received this, SMTP is configured correctly.</p>',
                'This is a test email from Joseph. If you received this, SMTP is configured correctly.'
            );
            return ['ok' => true, 'log' => implode("\n", $this->transcript)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'log' => implode("\n", $this->transcript) . "\nERROR: " . $e->getMessage()];
        }
    }

    private function deliver(array $cfg, string $toEmail, string $toName, string $subject, string $html, string $text): void
    {
        $host = $cfg['host'];
        $port = $cfg['port'];
        $timeout = max(1, $cfg['timeout']);
        $useSsl = $cfg['encryption'] === 'ssl';
        $useTls = $cfg['encryption'] === 'tls';

        $remote = ($useSsl ? 'ssl://' : '') . $host . ':' . $port;
        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout);
        if ($socket === false) {
            throw new \RuntimeException("Could not connect to {$host}:{$port} — {$errstr}");
        }
        stream_set_timeout($socket, $timeout);

        $this->expect($socket, '220');
        $this->command($socket, 'EHLO ' . gethostname(), '250');

        if ($useTls) {
            $this->command($socket, 'STARTTLS', '220');
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException('STARTTLS negotiation failed');
            }
            $this->log('[STARTTLS established]');
            $this->command($socket, 'EHLO ' . gethostname(), '250');
        }

        if ($cfg['username'] !== '') {
            $this->command($socket, 'AUTH LOGIN', '334');
            $this->command($socket, base64_encode($cfg['username']), '334');
            $this->command($socket, base64_encode($cfg['password']), '235', redactLog: true);
        }

        $this->command($socket, 'MAIL FROM:<' . $cfg['from_email'] . '>', '250');
        $this->command($socket, 'RCPT TO:<' . $toEmail . '>', ['250', '251']);
        $this->command($socket, 'DATA', '354');

        $boundary = 'joseph-' . bin2hex(random_bytes(8));
        $date = date('r');
        $messageId = '<' . bin2hex(random_bytes(12)) . '@' . ($_SERVER['HTTP_HOST'] ?? 'joseph.local') . '>';

        $headers = [
            'From: ' . $this->encodeHeader($cfg['from_name']) . ' <' . $cfg['from_email'] . '>',
            'To: ' . $this->encodeHeader($toName) . ' <' . $toEmail . '>',
            'Subject: ' . $this->encodeHeader($subject),
            'Date: ' . $date,
            'Message-ID: ' . $messageId,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $body = "--{$boundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
            . $this->dotStuff($text) . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n\r\n"
            . $this->dotStuff($html) . "\r\n"
            . "--{$boundary}--\r\n";

        $payload = implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n";
        fwrite($socket, $payload);
        $this->readResponse($socket, '250');

        $this->command($socket, 'QUIT', '221');
        fclose($socket);
    }

    private function command($socket, string $cmd, string|array $expect, bool $redactLog = false): void
    {
        fwrite($socket, $cmd . "\r\n");
        $this->log('> ' . ($redactLog ? '[redacted]' : $cmd));
        $this->expect($socket, $expect);
    }

    private function expect($socket, string|array $expect): void
    {
        $response = $this->readResponse($socket, $expect);
        $this->log('< ' . $response);
    }

    private function readResponse($socket, string|array $expect): string
    {
        $codes = is_array($expect) ? $expect : [$expect];
        $full = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                throw new \RuntimeException('Connection closed unexpectedly while reading SMTP response');
            }
            $full .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = substr($full, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new \RuntimeException('Unexpected SMTP response: ' . trim($full));
        }

        return trim($full);
    }

    private function log(string $line): void
    {
        $this->transcript[] = $line;
    }

    private function dotStuff(string $body): string
    {
        return preg_replace('/\n\./', "\n..", str_replace("\r\n", "\n", $body));
    }

    private function encodeHeader(string $value): string
    {
        if (preg_match('/[^\x20-\x7E]/', $value) === 1) {
            return '=?UTF-8?B?' . base64_encode($value) . '?=';
        }
        return $value;
    }

    private function sendViaPhpMail(string $toEmail, string $subject, string $html): bool
    {
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
        return @mail($toEmail, $subject, $html, $headers);
    }
}
