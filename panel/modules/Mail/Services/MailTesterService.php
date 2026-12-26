<?php

namespace RivoCP\Mail\Services;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

/**
 * 1-Click Mail-Tester.com Deliverability Integration (https://mail-tester.com/api-documentation).
 * Sends a clean multipart test email via local Postfix (signed by Rspamd DKIM) to a Mail-Tester
 * inbox and fetches the JSON score breakdown from `https://www.mail-tester.com/<id>?format=json`.
 */
class MailTesterService
{
    /**
     * Validate that a target address strictly belongs to mail-tester.com (prevents open-relay abuse).
     */
    public function isValidMailTesterAddress(string $address): bool
    {
        $addr = strtolower(trim($address));
        if (! filter_var($addr, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        [, $host] = explode('@', $addr, 2);

        return $host === 'mail-tester.com' || str_ends_with($host, '.mail-tester.com');
    }

    /**
     * Extract the Mail-Tester report slug from an address (e.g. `test-abc123@srv1.mail-tester.com` -> `test-abc123`).
     */
    public function extractReportId(string $address): ?string
    {
        $addr = trim($address);
        if (! $this->isValidMailTesterAddress($addr)) {
            return null;
        }

        [$local] = explode('@', $addr, 2);
        if (! preg_match('/^[A-Za-z0-9._-]{3,128}$/', $local)) {
            return null;
        }

        return $local;
    }

    public function reportUrl(string $address): ?string
    {
        $id = $this->extractReportId($address);

        return $id !== null ? "https://www.mail-tester.com/{$id}" : null;
    }

    /**
     * Build a unique Mail-Tester address from an API username prefix (e.g. `myuser` -> `myuser-rivocp-<rand>@mail-tester.com`).
     */
    public function generateAddressForUsername(string $username): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9._-]/', '', trim($username)) ?: 'rivocp';
        $rand = substr(bin2hex(random_bytes(5)), 0, 8);

        return strtolower("{$clean}-rivocp-{$rand}@mail-tester.com");
    }

    /**
     * Send a standards-compliant multipart/alternative test email via local Postfix (/usr/sbin/sendmail)
     * so Postfix + Rspamd apply real DKIM signing, SPF/HELO, and TLS delivery.
     *
     * @return array{ok: bool, message: string, report_url: ?string}
     */
    public function sendTestEmail(string $fromEmail, string $toAddress, string $domain): array
    {
        $from = strtolower(trim($fromEmail));
        $to = strtolower(trim($toAddress));
        $dom = strtolower(trim($domain));

        if (! filter_var($from, FILTER_VALIDATE_EMAIL) || ! str_ends_with($from, '@' . $dom)) {
            return [
                'ok' => false,
                'message' => 'Sender address must be a valid mailbox on ' . $dom,
                'report_url' => null,
            ];
        }

        if (! $this->isValidMailTesterAddress($to)) {
            return [
                'ok' => false,
                'message' => 'Target must be a valid @mail-tester.com address.',
                'report_url' => null,
            ];
        }

        $boundary = '=_RivoCP_' . bin2hex(random_bytes(8));
        $messageId = '<rivocp-' . bin2hex(random_bytes(8)) . '@' . $dom . '>';
        $date = gmdate('D, d M Y H:i:s +0000');

        $rawMessage = implode("\r\n", [
            "From: RivoCP Mail Check <{$from}>",
            "To: <{$to}>",
            "Subject: Deliverability & Authentication Check ({$dom})",
            "Date: {$date}",
            "Message-ID: {$messageId}",
            'MIME-Version: 1.0',
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
            '',
            "--{$boundary}",
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            '',
            "Hello,",
            '',
            "This is a routine deliverability and authentication verification message sent from {$dom} via RivoCP.",
            "It verifies SPF, DKIM signing, DMARC alignment, reverse DNS, and TLS transport security.",
            '',
            "Best regards,",
            "Postmaster ({$dom})",
            '',
            "--{$boundary}",
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            '',
            '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Deliverability Check</title></head>',
            '<body style="font-family:system-ui,-apple-system,sans-serif;color:#18181b;line-height:1.5;">',
            '<p>Hello,</p>',
            '<p>This is a routine deliverability and authentication verification message sent from <strong>' . htmlspecialchars($dom, ENT_QUOTES, 'UTF-8') . '</strong> via RivoCP.</p>',
            '<p>It verifies SPF, DKIM signing, DMARC alignment, reverse DNS, and TLS transport security.</p>',
            '<p>Best regards,<br>Postmaster (' . htmlspecialchars($dom, ENT_QUOTES, 'UTF-8') . ')</p>',
            '</body></html>',
            '',
            "--{$boundary}--",
            '',
        ]);

        $sendmail = is_executable('/usr/sbin/sendmail') ? '/usr/sbin/sendmail' : '/usr/lib/sendmail';
        if (! is_executable($sendmail)) {
            return [
                'ok' => false,
                'message' => 'Local sendmail binary not found (/usr/sbin/sendmail).',
                'report_url' => $this->reportUrl($to),
            ];
        }

        $proc = new Process([$sendmail, '-i', '-f', $from, $to]);
        $proc->setInput($rawMessage);
        $proc->setTimeout(15);
        $proc->run();

        if (! $proc->isSuccessful()) {
            return [
                'ok' => false,
                'message' => trim($proc->getErrorOutput() ?: $proc->getOutput() ?: 'sendmail exited with code ' . $proc->getExitCode()),
                'report_url' => $this->reportUrl($to),
            ];
        }

        return [
            'ok' => true,
            'message' => "Test email queued via Postfix from {$from} to {$to}.",
            'report_url' => $this->reportUrl($to),
        ];
    }

    /**
     * Fetch the Mail-Tester JSON API report (`https://www.mail-tester.com/<id>?format=json`).
     *
     * @return array{ok: bool, score: ?float, title: string, report_url: ?string, summary: string}
     */
    public function fetchReport(string $toAddress, string $locale = 'en'): array
    {
        $id = $this->extractReportId($toAddress);
        if ($id === null) {
            return [
                'ok' => false,
                'score' => null,
                'title' => 'Invalid Mail-Tester address',
                'report_url' => null,
                'summary' => 'Expected an @mail-tester.com address.',
            ];
        }

        $reportUrl = "https://www.mail-tester.com/{$id}";
        $lang = $locale === 'de' ? 'de-de' : 'en-us';

        try {
            $resp = Http::timeout(15)
                ->acceptJson()
                ->get($reportUrl, [
                    'format' => 'json',
                    'lang' => $lang,
                ]);

            if (! $resp->successful()) {
                return [
                    'ok' => false,
                    'score' => null,
                    'title' => 'Mail-Tester API HTTP ' . $resp->status(),
                    'report_url' => $reportUrl,
                    'summary' => 'Open the web report directly to inspect the score.',
                ];
            }

            $json = $resp->json();
            if (! is_array($json) || ($json['status'] ?? true) === false) {
                return [
                    'ok' => false,
                    'score' => null,
                    'title' => (string) ($json['title'] ?? 'Report not ready yet'),
                    'report_url' => $reportUrl,
                    'summary' => 'The test email may still be in transit — open the link in a few seconds.',
                ];
            }

            $mark = isset($json['mark']) ? round((float) $json['mark'], 1) : null;
            $title = (string) ($json['title'] ?? ($mark !== null ? "Score: {$mark} / 10" : 'Report ready'));

            $highlights = [];
            foreach (['signature' => 'Auth/DKIM/SPF', 'spamAssassin' => 'SpamAssassin', 'blacklists' => 'Blacklists'] as $key => $label) {
                if (isset($json[$key]['mark'])) {
                    $highlights[] = "{$label}: {$json[$key]['mark']}";
                }
            }

            return [
                'ok' => true,
                'score' => $mark,
                'title' => $title,
                'report_url' => $reportUrl,
                'summary' => $highlights !== [] ? implode(' · ', $highlights) : $title,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'score' => null,
                'title' => 'Mail-Tester API unreachable',
                'report_url' => $reportUrl,
                'summary' => $e->getMessage(),
            ];
        }
    }
}
