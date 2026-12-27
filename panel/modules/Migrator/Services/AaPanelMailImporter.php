<?php

namespace RivoCP\Migrator\Services;

use App\Models\MailDomain;
use App\Models\MailForwarding;
use App\Models\MailUser;
use Illuminate\Support\Facades\Schema;
use PDO;
use PharData;

/**
 * Parses and imports an aaPanel Mail Server (`mail_sys`) export archive (.tar.gz)
 * or directory containing `manifest.json` and/or `postfixadmin.db` into RivoCP.
 */
class AaPanelMailImporter
{
    /**
     * Read and normalize metadata from an aaPanel mail export archive (.tar.gz) or directory.
     *
     * @return array{
     *     domains: list<array{domain: string, active: bool, quota: int}>,
     *     mailboxes: list<array{email: string, local_part: string, domain: string, password: string, name: string, quota: int, active: bool}>,
     *     aliases: list<array{source: string, destination: string, domain: string, active: bool}>,
     *     alias_domains: list<array{source_domain: string, target_domain: string, active: bool}>,
     *     dkim: array<string, array{selector: string, private_key: string, public_txt: string}>,
     *     notes: list<string>
     * }
     */
    public static function inspect(string $sourcePath): array
    {
        $result = [
            'domains' => [],
            'mailboxes' => [],
            'aliases' => [],
            'alias_domains' => [],
            'dkim' => [],
            'notes' => [],
        ];

        if (! BackupArchiveAnalyzer::isSafeSourcePath($sourcePath) && ! self::isWindowsTempTestPath($sourcePath)) {
            $result['notes'][] = 'Ungültiger Quellpfad.';

            return $result;
        }

        if (is_dir($sourcePath)) {
            $manifestFile = rtrim($sourcePath, '/\\').DIRECTORY_SEPARATOR.'manifest.json';
            if (is_file($manifestFile)) {
                return self::parseManifestJson((string) file_get_contents($manifestFile), $result);
            }
            $sqliteFile = rtrim($sourcePath, '/\\').DIRECTORY_SEPARATOR.'postfixadmin.db';
            if (is_file($sqliteFile)) {
                return self::parsePostfixAdminSqlite($sqliteFile, $result);
            }
            $result['notes'][] = 'Weder manifest.json noch postfixadmin.db im Verzeichnis gefunden.';

            return $result;
        }

        if (is_file($sourcePath)) {
            $manifestRaw = self::extractSingleFileFromArchive($sourcePath, 'manifest.json');
            if ($manifestRaw !== null) {
                return self::parseManifestJson($manifestRaw, $result);
            }

            $sqliteRaw = self::extractSingleFileFromArchive($sourcePath, 'postfixadmin.db');
            if ($sqliteRaw !== null) {
                $tmpDb = tempnam(sys_get_temp_dir(), 'rivocp-pfa-');
                if ($tmpDb !== false) {
                    file_put_contents($tmpDb, $sqliteRaw);
                    try {
                        return self::parsePostfixAdminSqlite($tmpDb, $result);
                    } finally {
                        @unlink($tmpDb);
                    }
                }
            }

            $result['notes'][] = 'Archiv enthält weder manifest.json noch postfixadmin.db.';

            return $result;
        }

        $result['notes'][] = 'Archiv/Pfad existiert lokal nicht auf diesem Node (wird bei Ausführung durch rivocpd geprüft).';

        return $result;
    }

    /**
     * Import all discovered mail domains (with DKIM keys), mailboxes (preserving password hashes),
     * and aliases/forwardings into RivoCP's database.
     *
     * @return array{
     *     dry_run: bool,
     *     domains_created: int,
     *     domains_updated: int,
     *     mailboxes_created: int,
     *     mailboxes_updated: int,
     *     aliases_created: int,
     *     aliases_updated: int,
     *     dkim_imported: int,
     *     manifest: array<string, mixed>
     * }
     */
    public static function import(string $sourcePath, int $serverId = 1, bool $dryRun = true, bool $importDkim = true): array
    {
        $manifest = self::inspect($sourcePath);
        $stats = [
            'dry_run' => $dryRun,
            'domains_created' => 0,
            'domains_updated' => 0,
            'mailboxes_created' => 0,
            'mailboxes_updated' => 0,
            'aliases_created' => 0,
            'aliases_updated' => 0,
            'dkim_imported' => 0,
            'manifest' => $manifest,
        ];

        if ($dryRun) {
            return $stats;
        }

        // 1. Mail Domains + DKIM Keys
        if (Schema::hasTable('mail_domain')) {
            foreach ($manifest['domains'] as $dom) {
                $domainName = strtolower(trim($dom['domain']));
                if ($domainName === '') {
                    continue;
                }

                $dkim = $importDkim ? ($manifest['dkim'][$domainName] ?? null) : null;
                $attrs = [
                    'server_id' => $serverId,
                    'domain' => $domainName,
                    'active' => $dom['active'] ? 'y' : 'n',
                ];

                if (is_array($dkim) && ! empty($dkim['private_key'])) {
                    if (Schema::hasColumn('mail_domain', 'dkim')) {
                        $attrs['dkim'] = 'y';
                    }
                    if (Schema::hasColumn('mail_domain', 'dkim_selector')) {
                        $attrs['dkim_selector'] = $dkim['selector'] ?: 'default';
                    }
                    if (Schema::hasColumn('mail_domain', 'dkim_private')) {
                        $attrs['dkim_private'] = $dkim['private_key'];
                    }
                    if (Schema::hasColumn('mail_domain', 'dkim_public') && ! empty($dkim['public_txt'])) {
                        $attrs['dkim_public'] = $dkim['public_txt'];
                    }
                    $stats['dkim_imported']++;
                }

                $existing = MailDomain::query()->where('domain', $domainName)->first();
                if ($existing) {
                    $existing->forceFill($attrs)->save();
                    $stats['domains_updated']++;
                } else {
                    MailDomain::unguarded(fn () => MailDomain::query()->create(array_merge([
                        'sys_userid' => 1,
                        'sys_groupid' => 1,
                        'sys_perm_user' => 'riud',
                        'sys_perm_group' => 'riud',
                        'sys_perm_other' => '',
                    ], $attrs)));
                    $stats['domains_created']++;
                }
            }
        }

        // 2. Mailboxes (preserving existing password hashes so users keep their passwords!)
        if (Schema::hasTable('mail_user')) {
            foreach ($manifest['mailboxes'] as $mb) {
                $email = strtolower(trim($mb['email']));
                if ($email === '' || ! str_contains($email, '@')) {
                    continue;
                }
                [$local, $domain] = explode('@', $email, 2);
                $maildir = "/var/vmail/{$domain}/{$local}";

                $attrs = [
                    'server_id' => $serverId,
                    'email' => $email,
                    'login' => $email,
                    'name' => mb_substr((string) ($mb['name'] ?? ''), 0, 64),
                    'uid' => 5000,
                    'gid' => 5000,
                    'maildir' => $maildir,
                    'homedir' => '/var/vmail',
                    'quota' => max(0, (int) ($mb['quota'] ?? 0)),
                    'postfix' => $mb['active'] ? 'y' : 'n',
                    'access' => $mb['active'] ? 'y' : 'n',
                ];
                if (! empty($mb['password'])) {
                    $attrs['password'] = $mb['password'];
                }

                $existing = MailUser::query()->where('email', $email)->first();
                if ($existing) {
                    $existing->fill($attrs)->save();
                    $stats['mailboxes_updated']++;
                } else {
                    MailUser::query()->create(array_merge([
                        'sys_userid' => 1,
                        'sys_groupid' => 1,
                        'sys_perm_user' => 'riud',
                        'sys_perm_group' => 'riud',
                        'sys_perm_other' => '',
                        'move_junk' => 'y',
                        'disableimap' => 'n',
                        'disablepop3' => 'n',
                        'autoresponder' => 'n',
                    ], $attrs));
                    $stats['mailboxes_created']++;
                }
            }
        }

        // 3. Aliases, Forwardings & Domain Aliases
        if (Schema::hasTable('mail_forwarding')) {
            foreach ($manifest['aliases'] as $al) {
                $src = strtolower(trim($al['source']));
                $dst = strtolower(trim($al['destination']));
                if ($src === '' || $dst === '') {
                    continue;
                }
                $type = str_starts_with($src, '@') ? 'catchall' : (str_contains($dst, ',') ? 'forward' : 'alias');

                $existing = MailForwarding::query()->where('source', $src)->first();
                $attrs = [
                    'server_id' => $serverId,
                    'source' => $src,
                    'destination' => $dst,
                    'type' => $type,
                    'active' => $al['active'] ? 'y' : 'n',
                ];
                if ($existing) {
                    $existing->fill($attrs)->save();
                    $stats['aliases_updated']++;
                } else {
                    MailForwarding::query()->create(array_merge([
                        'sys_userid' => 1,
                        'sys_groupid' => 1,
                        'sys_perm_user' => 'riud',
                        'sys_perm_group' => 'riud',
                        'sys_perm_other' => '',
                    ], $attrs));
                    $stats['aliases_created']++;
                }
            }

            foreach ($manifest['alias_domains'] as $ad) {
                $srcDom = '@'.ltrim(strtolower(trim($ad['source_domain'])), '@');
                $dstDom = '@'.ltrim(strtolower(trim($ad['target_domain'])), '@');
                if ($srcDom === '@' || $dstDom === '@') {
                    continue;
                }
                $existing = MailForwarding::query()->where('source', $srcDom)->first();
                $attrs = [
                    'server_id' => $serverId,
                    'source' => $srcDom,
                    'destination' => $dstDom,
                    'type' => 'aliasdomain',
                    'active' => $ad['active'] ? 'y' : 'n',
                ];
                if ($existing) {
                    $existing->fill($attrs)->save();
                    $stats['aliases_updated']++;
                } else {
                    MailForwarding::query()->create(array_merge([
                        'sys_userid' => 1,
                        'sys_groupid' => 1,
                        'sys_perm_user' => 'riud',
                        'sys_perm_group' => 'riud',
                        'sys_perm_other' => '',
                    ], $attrs));
                    $stats['aliases_created']++;
                }
            }
        }

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    private static function parseManifestJson(string $raw, array $base): array
    {
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            $base['notes'][] = 'manifest.json konnte nicht geparst werden.';

            return $base;
        }

        foreach ((array) ($decoded['domains'] ?? []) as $d) {
            if (! is_array($d) || empty($d['domain'])) {
                continue;
            }
            $base['domains'][] = [
                'domain' => strtolower(trim((string) $d['domain'])),
                'active' => (bool) ($d['active'] ?? true),
                'quota' => (int) ($d['quota'] ?? 0),
            ];
        }

        foreach ((array) ($decoded['mailboxes'] ?? []) as $m) {
            if (! is_array($m) || empty($m['email'])) {
                continue;
            }
            $email = strtolower(trim((string) $m['email']));
            if (! str_contains($email, '@')) {
                continue;
            }
            [$local, $dom] = explode('@', $email, 2);
            $base['mailboxes'][] = [
                'email' => $email,
                'local_part' => (string) ($m['local_part'] ?? $local),
                'domain' => (string) ($m['domain'] ?? $dom),
                'password' => (string) ($m['password'] ?? ''),
                'name' => (string) ($m['name'] ?? ''),
                'quota' => (int) ($m['quota'] ?? 0),
                'active' => (bool) ($m['active'] ?? true),
            ];
        }

        foreach ((array) ($decoded['aliases'] ?? []) as $a) {
            if (! is_array($a) || empty($a['source']) || empty($a['destination'])) {
                continue;
            }
            $base['aliases'][] = [
                'source' => strtolower(trim((string) $a['source'])),
                'destination' => strtolower(trim((string) $a['destination'])),
                'domain' => strtolower(trim((string) ($a['domain'] ?? ''))),
                'active' => (bool) ($a['active'] ?? true),
            ];
        }

        foreach ((array) ($decoded['alias_domains'] ?? []) as $ad) {
            if (! is_array($ad) || empty($ad['source_domain']) || empty($ad['target_domain'])) {
                continue;
            }
            $base['alias_domains'][] = [
                'source_domain' => strtolower(trim((string) $ad['source_domain'])),
                'target_domain' => strtolower(trim((string) $ad['target_domain'])),
                'active' => (bool) ($ad['active'] ?? true),
            ];
        }

        foreach ((array) ($decoded['dkim'] ?? []) as $dom => $dk) {
            if (! is_array($dk) || empty($dk['private_key'])) {
                continue;
            }
            $base['dkim'][strtolower(trim((string) $dom))] = [
                'selector' => (string) ($dk['selector'] ?? 'default'),
                'private_key' => (string) $dk['private_key'],
                'public_txt' => (string) ($dk['public_txt'] ?? ''),
            ];
        }

        $base['notes'][] = sprintf(
            'aaPanel Mail-Manifest geladen: %d Domains, %d Postfächer (Passwort-Hashes erhalten), %d Aliase, %d DKIM-Schlüssel.',
            count($base['domains']),
            count($base['mailboxes']),
            count($base['aliases']),
            count($base['dkim'])
        );

        return $base;
    }

    /**
     * Fallback: parse aaPanel's raw `/www/vmail/postfixadmin.db` SQLite database directly.
     *
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    private static function parsePostfixAdminSqlite(string $sqlitePath, array $base): array
    {
        try {
            $pdo = new PDO('sqlite:'.$sqlitePath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);

            if (in_array('domain', $tables, true)) {
                foreach ($pdo->query('SELECT * FROM domain')->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $dom = strtolower(trim((string) ($row['domain'] ?? '')));
                    if ($dom === '' || $dom === 'all') {
                        continue;
                    }
                    $base['domains'][] = [
                        'domain' => $dom,
                        'active' => (bool) ((int) ($row['active'] ?? 1)),
                        'quota' => (int) ($row['quota'] ?? 0),
                    ];
                }
            }

            if (in_array('mailbox', $tables, true)) {
                foreach ($pdo->query('SELECT * FROM mailbox')->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $email = strtolower(trim((string) ($row['username'] ?? '')));
                    if ($email === '' || ! str_contains($email, '@')) {
                        continue;
                    }
                    [$local, $dom] = explode('@', $email, 2);
                    $base['mailboxes'][] = [
                        'email' => $email,
                        'local_part' => strtolower(trim((string) ($row['local_part'] ?? $local))),
                        'domain' => strtolower(trim((string) ($row['domain'] ?? $dom))),
                        'password' => (string) ($row['password'] ?? ''),
                        'name' => (string) ($row['name'] ?? ''),
                        'quota' => (int) ($row['quota'] ?? 0),
                        'active' => (bool) ((int) ($row['active'] ?? 1)),
                    ];
                }
            }

            if (in_array('alias', $tables, true)) {
                foreach ($pdo->query('SELECT * FROM alias')->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $addr = strtolower(trim((string) ($row['address'] ?? '')));
                    $goto = strtolower(trim((string) ($row['goto'] ?? '')));
                    if ($addr === '' || $goto === '' || $addr === $goto) {
                        continue;
                    }
                    $base['aliases'][] = [
                        'source' => $addr,
                        'destination' => $goto,
                        'domain' => strtolower(trim((string) ($row['domain'] ?? ''))),
                        'active' => (bool) ((int) ($row['active'] ?? 1)),
                    ];
                }
            }

            $base['notes'][] = sprintf(
                'aaPanel postfixadmin.db direkt gelesen: %d Domains, %d Postfächer, %d Aliase.',
                count($base['domains']),
                count($base['mailboxes']),
                count($base['aliases'])
            );
        } catch (\Throwable $e) {
            $base['notes'][] = 'Fehler beim Lesen von postfixadmin.db: '.$e->getMessage();
        }

        return $base;
    }

    private static function extractSingleFileFromArchive(string $archivePath, string $filename): ?string
    {
        try {
            $phar = new PharData($archivePath);
            foreach ([$filename, './'.$filename] as $candidate) {
                if (isset($phar[$candidate])) {
                    return (string) file_get_contents($phar[$candidate]->getPathname());
                }
            }
        } catch (\Throwable) {
            // Fall through if archive is compressed in a format PharData cannot open directly
        }

        return null;
    }

    private static function isWindowsTempTestPath(string $path): bool
    {
        return PHP_OS_FAMILY === 'Windows' && ! str_contains($path, '..') && preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }
}
