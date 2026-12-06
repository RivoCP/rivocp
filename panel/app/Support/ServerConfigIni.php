<?php

namespace App\Support;

/**
 * Lossless INI parser & merger for `server.config`.
 * Preserves all untouched sections, comments, and keys in their original order.
 */
class ServerConfigIni
{
    /**
     * Keys stored as 'y' / 'n' in `server.config` that should be hydrated as booleans for Filament Toggle components.
     *
     * @var array<string, array<int, string>>
     */
    public const BOOLEAN_KEYS = [
        'server' => [
            'auto_network_configuration',
            'monitor_system_updates',
            'backup_dir_is_mount',
            'backup_delete',
            'backup_mysqldump_single_transaction',
        ],
        'web' => [
            'apps_vhost_enabled',
            'enable_sni',
            'skip_le_check',
            'le_auto_cleanup',
            'web_folder_protection',
            'overtraffic_disable_web',
            'overquota_db_notify_admin',
            'overquota_db_notify_client',
        ],
        'mail' => [
            'mailbox_quota_stats',
            'overquota_notify_admin',
            'overquota_notify_client',
            'rspamd_dmarc_enforcement',
            'reject_sender_login_mismatch',
            'send_incoming_bcc',
            'enable_custom_login',
            'show_per_domain_relay_options',
            'mailbox_show_autoresponder_tab',
            'mailbox_show_mail_filter_tab',
            'mailbox_show_custom_rules_tab',
            'mailboxlist_webmail_link',
            'smtp_enabled',
            'smtp_accept_invalid_cert',
            'enable_welcome_mail',
        ],
        'dns' => [
            'disable_bind_log',
            'dns_show_zoneexport',
        ],
        'rescue' => [
            'try_rescue',
            'do_not_try_rescue_httpd',
            'do_not_try_rescue_mysql',
            'do_not_try_rescue_mail',
            'do_not_try_rescue_mongodb',
        ],
        'sites' => [
            'dblist_phpmyadmin_link',
            'vhost_subdomains',
            'vhost_aliasdomains',
            'backups_include_into_web_quota',
            'reseller_can_use_options',
            'client_protection',
            'le_caa_autocreate_options',
        ],
        'misc' => [
            'maintenance_mode',
            'session_allow_endless',
            'show_delete_on_forms',
        ],
        'domains' => [
            'use_domain_module',
        ],
    ];

    /**
     * Parse an INI string into `[section => [key => value]]`.
     *
     * @return array<string, array<string, string>>
     */
    public static function parse(?string $raw): array
    {
        $result = [];
        $currentSection = 'global';
        $lines = preg_split('/\r\n|\r|\n/', (string) $raw) ?: [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, ';') || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (preg_match('/^\[([^\]]+)\]$/', $trimmed, $m)) {
                $currentSection = trim($m[1]);
                if (! isset($result[$currentSection])) {
                    $result[$currentSection] = [];
                }
                continue;
            }

            $eqPos = strpos($line, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($line, 0, $eqPos));
            if ($key === '') {
                continue;
            }
            $value = trim(substr($line, $eqPos + 1));
            $result[$currentSection][$key] = $value;
        }

        return $result;
    }

    /**
     * Convert parsed INI data to Filament form state (converting known 'y'/'n' keys to bool).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function toFormState(?string $raw): array
    {
        $parsed = self::parse($raw);
        foreach (self::BOOLEAN_KEYS as $section => $keys) {
            foreach ($keys as $key) {
                if (isset($parsed[$section][$key])) {
                    $val = strtolower(trim((string) $parsed[$section][$key]));
                    $parsed[$section][$key] = in_array($val, ['y', '1', 'true', 'yes', 'on'], true);
                }
            }
        }

        return $parsed;
    }

    /**
     * Convert Filament form state (`ini` nested array) back to string key/values and
     * losslessly merge them into the existing raw INI string.
     *
     * @param  array<string, array<string, mixed>>  $updates
     */
    public static function merge(?string $existingRaw, array $updates): string
    {
        // Normalize updates to string values
        $normalized = [];
        foreach ($updates as $section => $pairs) {
            if (! is_array($pairs)) {
                continue;
            }
            $sec = trim((string) $section);
            if ($sec === '') {
                continue;
            }
            $boolKeys = self::BOOLEAN_KEYS[$sec] ?? [];
            foreach ($pairs as $key => $val) {
                $k = trim((string) $key);
                if ($k === '') {
                    continue;
                }
                if (in_array($k, $boolKeys, true)) {
                    if ($val === null) {
                        continue;
                    }
                    $normalized[$sec][$k] = $val ? 'y' : 'n';
                } elseif ($val !== null) {
                    $normalized[$sec][$k] = str_replace(["\r", "\n"], ' ', (string) $val);
                }
            }
        }

        $lines = preg_split('/\r\n|\r|\n/', (string) $existingRaw) ?: [];
        $output = [];
        $currentSection = null;
        $writtenKeys = [];
        $seenSections = [];

        $flushPendingKeys = function (?string $sec) use (&$output, &$normalized, &$writtenKeys): void {
            if ($sec === null || ! isset($normalized[$sec])) {
                return;
            }
            foreach ($normalized[$sec] as $k => $v) {
                if (! isset($writtenKeys[$sec][$k])) {
                    $output[] = $k . '=' . $v;
                    $writtenKeys[$sec][$k] = true;
                }
            }
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if (preg_match('/^\[([^\]]+)\]$/', $trimmed, $m)) {
                $flushPendingKeys($currentSection);
                $currentSection = trim($m[1]);
                $seenSections[$currentSection] = true;
                $output[] = '[' . $currentSection . ']';
                continue;
            }

            if ($currentSection !== null && $trimmed !== '' && ! str_starts_with($trimmed, ';') && ! str_starts_with($trimmed, '#')) {
                $eqPos = strpos($line, '=');
                if ($eqPos !== false) {
                    $key = trim(substr($line, 0, $eqPos));
                    if ($key !== '' && isset($normalized[$currentSection]) && array_key_exists($key, $normalized[$currentSection])) {
                        $output[] = $key . '=' . $normalized[$currentSection][$key];
                        $writtenKeys[$currentSection][$key] = true;
                        continue;
                    }
                }
            }

            $output[] = $line;
        }

        $flushPendingKeys($currentSection);

        // Append any brand-new sections that did not exist in the original INI
        foreach ($normalized as $sec => $pairs) {
            if (isset($seenSections[$sec]) || empty($pairs)) {
                continue;
            }
            if (! empty($output) && trim((string) end($output)) !== '') {
                $output[] = '';
            }
            $output[] = '[' . $sec . ']';
            foreach ($pairs as $k => $v) {
                $output[] = $k . '=' . $v;
            }
        }

        // Trim leading empty lines if raw was empty
        $joined = implode("\n", $output);

        return ltrim($joined, "\n");
    }
}
