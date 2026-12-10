<?php

namespace RivoCP\Migrator\Services;

class BackupArchiveAnalyzer
{
    /**
     * Supported source archive / directory formats (neutral, format-based naming).
     *
     * @return array<string, string>
     */
    public static function formats(): array
    {
        return [
            'generic_archive' => 'Standard Hosting-Backup-Archiv (.tar.gz / .tar.zst / .zip)',
            'directory_tree' => 'Lokales Server-Verzeichnis (/var/www, /var/vmail, SQL-Dumps)',
            'rivocp_export' => 'RivoCP Multi-Server Export-Paket (.rivo.tar.zst)',
            'bind_zones' => 'BIND9 DNS-Zonendateien (/etc/bind/zones/*.zone)',
            'maildir_bundle' => 'Maildir + Postfach-CSV-Import',
        ];
    }

    /**
     * Validate a migration source path (must be an absolute local path without shell metacharacters or traversal).
     */
    public static function isSafeSourcePath(string $path): bool
    {
        $trimmed = trim($path);
        if ($trimmed === '' || strlen($trimmed) > 512) {
            return false;
        }
        if (str_contains($trimmed, '..') || preg_match('/[;&|`$<>\\r\\n]/', $trimmed)) {
            return false;
        }

        return str_starts_with($trimmed, '/');
    }

    /**
     * Build a structured migration plan from a local directory or archive path.
     *
     * @return array{format: string, source: string, exists: bool, items: array{web_roots: int, sql_dumps: int, maildirs: int, dns_zones: int}, notes: list<string>}
     */
    public static function analyze(string $format, string $sourcePath): array
    {
        $exists = is_file($sourcePath) || is_dir($sourcePath);
        $items = ['web_roots' => 0, 'sql_dumps' => 0, 'maildirs' => 0, 'dns_zones' => 0];
        $notes = [];

        if (! $exists) {
            $notes[] = 'Pfad existiert lokal auf diesem Panel-Node nicht (wird bei Ausführung direkt auf dem Ziel-Node durch rivocpd geprüft).';
        } elseif (is_dir($sourcePath)) {
            $items['sql_dumps'] = count(glob(rtrim($sourcePath, '/').'/*.sql*') ?: []);
            $items['dns_zones'] = count(glob(rtrim($sourcePath, '/').'/*.zone') ?: []);
            $items['web_roots'] = is_dir(rtrim($sourcePath, '/').'/web') ? 1 : count(glob(rtrim($sourcePath, '/').'/*/web') ?: []);
            $items['maildirs'] = is_dir(rtrim($sourcePath, '/').'/Maildir') ? 1 : count(glob(rtrim($sourcePath, '/').'/*/Maildir') ?: []);
            $notes[] = 'Verzeichnis-Analyse erfolgreich abgeschlossen.';
        } else {
            $notes[] = 'Archiv-Datei erkannt — detailliertes Entpacken & Dry-Run-Mapping erfolgt atomar im Go-Agent (rivocpd).';
        }

        return [
            'format' => array_key_exists($format, self::formats()) ? $format : 'generic_archive',
            'source' => $sourcePath,
            'exists' => $exists,
            'items' => $items,
            'notes' => $notes,
        ];
    }
}
