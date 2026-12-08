<?php

namespace RivoCP\Notifications\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Dispatches RivoCP system alerts to configured notification channels with SSRF guards.
 */
class AlertDispatcher
{
    /**
     * @return array{ok: bool, error: string}
     */
    public function sendToChannel(object $channel, string $eventType, string $severity, string $subject, string $body): array
    {
        try {
            $target = Crypt::decryptString((string) $channel->target_encrypted);
        } catch (\Throwable) {
            return ['ok' => false, 'error' => 'Failed to decrypt channel target.'];
        }

        $driver = (string) ($channel->driver ?: 'webhook');
        $ok = false;
        $err = '';

        try {
            if ($driver === 'email') {
                Mail::raw($body, static function ($msg) use ($target, $subject): void {
                    $msg->to($target)->subject('[RivoCP] ' . $subject);
                });
                $ok = true;
            } elseif (in_array($driver, ['webhook', 'discord', 'gotify', 'telegram'], true)) {
                if (! $this->isSafeHttpsUrl($target)) {
                    $err = 'Nur sichere HTTPS-URLs (keine privaten/lokalen IPs) erlaubt.';
                } else {
                    $payload = match ($driver) {
                        'discord' => ['content' => "**[RivoCP · {$severity}] {$subject}**\n{$body}"],
                        'gotify' => ['title' => "[RivoCP] {$subject}", 'message' => $body, 'priority' => $severity === 'critical' ? 8 : 5],
                        'telegram' => ['text' => "[RivoCP · {$severity}] {$subject}\n{$body}"],
                        default => [
                            'source' => 'rivocp',
                            'event' => $eventType,
                            'severity' => $severity,
                            'subject' => $subject,
                            'message' => $body,
                            'timestamp' => now()->toIso8601String(),
                        ],
                    };
                    $resp = Http::timeout(10)->post($target, $payload);
                    $ok = $resp->successful();
                    if (! $ok) {
                        $err = 'HTTP ' . $resp->status();
                    }
                }
            }
        } catch (\Throwable $e) {
            $ok = false;
            $err = $e->getMessage();
        }

        if (Schema::hasTable('rivo_notification_logs')) {
            DB::table('rivo_notification_logs')->insert([
                'channel_id' => (int) ($channel->id ?? 0) ?: null,
                'event_type' => $eventType,
                'severity' => $severity,
                'subject' => substr($subject, 0, 255),
                'status' => $ok ? 'sent' : 'failed',
                'error_message' => $err !== '' ? $err : null,
                'created_at' => now(),
            ]);
        }

        if ($ok && ! empty($channel->id) && Schema::hasTable('rivo_notification_channels')) {
            DB::table('rivo_notification_channels')->where('id', (int) $channel->id)->update(['last_sent_at' => now()]);
        }

        return ['ok' => $ok, 'error' => $err];
    }

    public function isSafeHttpsUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        return true;
    }
}
