<?php

namespace App\Services;

use App\Models\Server;
use App\Support\ServerConfigIni;
use Illuminate\Support\Facades\Http;

/**
 * Fetches live statistics and recent scan history from the local Rspamd controller API
 * (127.0.0.1:11334) and strictly filters all history/metrics per mail domain so tenants
 * never see mail metadata belonging to other domains or clients.
 */
class RspamdStatsService
{
    private const DEFAULT_URL = 'http://127.0.0.1:11334';

    /**
     * @return array{
     *   online: bool,
     *   domain: string,
     *   domain_stats: array{scanned: int, ham: int, spam: int, rejected: int, greylisted: int},
     *   server_stats: array{scanned: int, ham: int, spam: int, rejected: int, greylisted: int},
     *   history: array<int, array{time: string, sender: string, recipient: string, action: string, score: float, required_score: float, subject: string}>
     * }
     */
    public function forDomain(string $domain, bool $includeServerTotals = false): array
    {
        $domainNorm = strtolower(trim($domain));
        $empty = [
            'online' => false,
            'domain' => $domainNorm,
            'domain_stats' => ['scanned' => 0, 'ham' => 0, 'spam' => 0, 'rejected' => 0, 'greylisted' => 0],
            'server_stats' => ['scanned' => 0, 'ham' => 0, 'spam' => 0, 'rejected' => 0, 'greylisted' => 0],
            'history' => [],
        ];

        if ($domainNorm === '' || PHP_OS_FAMILY === 'Windows') {
            return $empty;
        }

        $baseUrl = rtrim((string) config('services.rspamd.url', self::DEFAULT_URL), '/');
        $password = (string) config('services.rspamd.password', '');

        try {
            $server = Server::query()->where('mail_server', 1)->orderBy('server_id')->first()
                ?? Server::query()->orderBy('server_id')->first();
            if ($server && ! empty($server->config)) {
                $mailCfg = ServerConfigIni::parse((string) $server->config)['mail'] ?? [];
                if (! empty($mailCfg['rspamd_url'])) {
                    $baseUrl = rtrim((string) $mailCfg['rspamd_url'], '/');
                }
                if ($password === '' && ! empty($mailCfg['rspamd_password'])) {
                    $password = (string) $mailCfg['rspamd_password'];
                }
            }
        } catch (\Throwable) {
            // Fall back to default URL/config
        }

        try {
            $req = Http::timeout(2)->acceptJson();
            if ($password !== '') {
                $req = $req->withHeaders(['Password' => $password]);
            }

            $statResp = $req->get($baseUrl . '/stat');
            if (! $statResp->successful()) {
                return $empty;
            }

            $stat = (array) $statResp->json();
            $actions = (array) ($stat['actions'] ?? []);

            $serverStats = $includeServerTotals ? [
                'scanned' => (int) ($stat['scanned'] ?? 0),
                'ham' => (int) ($actions['no action'] ?? 0),
                'spam' => (int) ($actions['add header'] ?? 0) + (int) ($actions['rewrite subject'] ?? 0),
                'rejected' => (int) ($actions['reject'] ?? 0) + (int) ($actions['soft reject'] ?? 0),
                'greylisted' => (int) ($actions['greylist'] ?? 0),
            ] : $empty['server_stats'];

            $histResp = $req->get($baseUrl . '/history');
            $rawRows = $histResp->successful() ? (array) ($histResp->json('rows') ?? []) : [];

            $suffix = '@' . $domainNorm;
            $domainStats = ['scanned' => 0, 'ham' => 0, 'spam' => 0, 'rejected' => 0, 'greylisted' => 0];
            $filteredHistory = [];

            foreach ($rawRows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $sender = strtolower((string) ($row['sender_smtp'] ?? ''));
                $rcpts = array_map(fn ($r) => strtolower((string) $r), (array) ($row['rcpt_smtp'] ?? []));

                $matches = str_ends_with($sender, $suffix);
                if (! $matches) {
                    foreach ($rcpts as $rcpt) {
                        if (str_ends_with($rcpt, $suffix)) {
                            $matches = true;
                            break;
                        }
                    }
                }

                if (! $matches) {
                    continue;
                }

                $action = strtolower((string) ($row['action'] ?? 'no action'));
                $domainStats['scanned']++;
                match ($action) {
                    'no action' => $domainStats['ham']++,
                    'add header', 'rewrite subject' => $domainStats['spam']++,
                    'reject', 'soft reject' => $domainStats['rejected']++,
                    'greylist' => $domainStats['greylisted']++,
                    default => null,
                };

                if (count($filteredHistory) < 15) {
                    $ts = (int) ($row['unix_time'] ?? 0);
                    $filteredHistory[] = [
                        'time' => $ts > 0 ? date('d.m. H:i', $ts) : '—',
                        'sender' => (string) ($row['sender_smtp'] ?? '—'),
                        'recipient' => implode(', ', (array) ($row['rcpt_smtp'] ?? [])) ?: '—',
                        'action' => $action,
                        'score' => round((float) ($row['score'] ?? 0), 2),
                        'required_score' => round((float) ($row['required_score'] ?? 15), 1),
                        'subject' => (string) ($row['subject'] ?? ''),
                    ];
                }
            }

            return [
                'online' => true,
                'domain' => $domainNorm,
                'domain_stats' => $domainStats,
                'server_stats' => $serverStats,
                'history' => $filteredHistory,
            ];
        } catch (\Throwable) {
            return $empty;
        }
    }
}
