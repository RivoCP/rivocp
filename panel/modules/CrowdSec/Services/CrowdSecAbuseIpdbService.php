<?php

namespace RivoCP\CrowdSec\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * AbuseIPDB API v2 client (`https://api.abuseipdb.com/api/v2/`) for
 * live IP reputation checks (`/check`) and 1-click abuse reporting (`/report`).
 */
class CrowdSecAbuseIpdbService
{
    private const BASE_URL = 'https://api.abuseipdb.com/api/v2';

    /**
     * Query AbuseIPDB `/api/v2/check` for an IPv4/IPv6 address (cached 10 minutes).
     *
     * @return array<string, mixed>|null
     */
    public function check(string $ip, string $apiKey, int $maxAgeInDays = 90): ?array
    {
        $apiKey = trim($apiKey);
        $ip = trim($ip);
        if ($apiKey === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $maxAgeInDays = max(1, min(365, $maxAgeInDays));
        $cacheKey = 'rivocp:abuseipdb:check:' . hash('sha256', $ip . '|' . $maxAgeInDays);

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($ip, $apiKey, $maxAgeInDays): ?array {
            try {
                $resp = Http::baseUrl(self::BASE_URL)
                    ->withHeaders([
                        'Key' => $apiKey,
                        'Accept' => 'application/json',
                    ])
                    ->timeout(8)
                    ->get('/check', [
                        'ipAddress' => $ip,
                        'maxAgeInDays' => $maxAgeInDays,
                    ]);

                if (! $resp->successful()) {
                    return null;
                }

                $data = $resp->json('data');

                return is_array($data) ? $data : null;
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /**
     * Report an attacking IP to AbuseIPDB `/api/v2/report`.
     *
     * @return array{ok: bool, score: ?int, error: ?string}
     */
    public function report(string $ip, string $apiKey, string $scenario = '', string $comment = ''): array
    {
        $apiKey = trim($apiKey);
        $ip = trim($ip);
        if ($apiKey === '') {
            return ['ok' => false, 'score' => null, 'error' => 'Missing AbuseIPDB API v2 key'];
        }
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return ['ok' => false, 'score' => null, 'error' => 'Invalid IP address'];
        }

        $categories = self::mapScenarioToCategories($scenario);
        $cleanComment = trim($comment) !== ''
            ? mb_substr(trim($comment), 0, 1024)
            : mb_substr("Blocked by CrowdSec / RivoCP IPS ({$scenario})", 0, 1024);

        try {
            $resp = Http::baseUrl(self::BASE_URL)
                ->withHeaders([
                    'Key' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->asForm()
                ->timeout(8)
                ->post('/report', [
                    'ip' => $ip,
                    'categories' => $categories,
                    'comment' => $cleanComment,
                ]);

            if (! $resp->successful()) {
                $detail = (string) ($resp->json('errors.0.detail') ?? ('HTTP ' . $resp->status()));

                return ['ok' => false, 'score' => null, 'error' => $detail];
            }

            $score = $resp->json('data.abuseConfidenceScore');

            return [
                'ok' => true,
                'score' => is_numeric($score) ? (int) $score : null,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'score' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Map a CrowdSec scenario name to official AbuseIPDB v2 category IDs.
     */
    public static function mapScenarioToCategories(string $scenario): string
    {
        $s = strtolower($scenario);

        if (str_contains($s, 'ssh')) {
            return '18,22'; // Brute-Force, SSH
        }
        if (str_contains($s, 'sqli') || str_contains($s, 'sql')) {
            return '16,21'; // SQL Injection, Web App Attack
        }
        if (str_contains($s, 'smtp') || str_contains($s, 'postfix') || str_contains($s, 'dovecot') || str_contains($s, 'imap') || str_contains($s, 'pop3') || str_contains($s, 'spam')) {
            return '11,18'; // Email Spam, Brute-Force
        }
        if (str_contains($s, 'ftp')) {
            return '5,18'; // FTP Brute-Force
        }
        if (str_contains($s, 'http') || str_contains($s, 'nginx') || str_contains($s, 'apache') || str_contains($s, 'caddy') || str_contains($s, 'scan') || str_contains($s, 'crawl')) {
            return '14,19,21'; // Port Scan, Bad Web Bot, Web App Attack
        }

        return '15,18'; // Hacking, Brute-Force
    }
}
