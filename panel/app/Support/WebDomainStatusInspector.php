<?php

namespace App\Support;

use App\Models\WebDomain;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\Certificates\Models\Certificate;
use RivoCP\Web\Models\WebSiteProfile;

/**
 * Resolves live runtime metadata for websites shown in WebDomainsTable:
 * - Effective PHP version (named ServerPhp or detected system PHP version) / Proxy stack
 * - TLS certificate validity & remaining days (DB certificate, PEM column, or readable cert file)
 * - Active feature flags (HTTPS redirect, HTTP/2, HTTP/3, Brotli, HSTS, WAF, Cache, WebSocket, Stats, Backup, Redirect)
 *
 * Renders self-hosted FontAwesome badges without any external CDN dependencies.
 */
final class WebDomainStatusInspector
{
    private static ?bool $hasProfilesTable = null;

    private static ?bool $hasCertificatesTable = null;

    public static function resetCache(): void
    {
        self::$hasProfilesTable = null;
        self::$hasCertificatesTable = null;
    }

    public static function getProfile(WebDomain $record): ?WebSiteProfile
    {
        if (self::$hasProfilesTable === null) {
            self::$hasProfilesTable = Schema::hasTable('rivo_web_site_profiles');
        }

        if (! self::$hasProfilesTable) {
            return null;
        }

        if ($record->relationLoaded('siteProfile')) {
            return $record->getRelation('siteProfile');
        }

        return $record->siteProfile()->first();
    }

    /**
     * @return array{label: string, icon: string, tone: string, tooltip: string}
     */
    public static function resolvePhpInfo(WebDomain $record, ?WebSiteProfile $profile = null): array
    {
        $profile ??= self::getProfile($record);

        if ($profile?->web_stack === 'app_proxy') {
            $target = trim((string) ($profile->upstream_url ?? ''));
            $portLabel = '';
            if ($target !== '' && preg_match('/:(\d{2,5})/', $target, $m)) {
                $portLabel = ' :' . $m[1];
            } elseif ((int) ($profile->apache_backend_port ?? 0) > 0) {
                $portLabel = ' :' . (int) $profile->apache_backend_port;
            }

            return [
                'label' => 'Proxy' . $portLabel,
                'icon' => 'fa-solid fa-shuffle',
                'tone' => 'violet',
                'tooltip' => $target !== ''
                    ? RivoLang::label('Reverse Proxy Ziel: ', 'Reverse Proxy Target: ') . $target
                    : RivoLang::label('Reverse Proxy Modus', 'Reverse Proxy Mode'),
            ];
        }

        $phpMode = (string) ($record->php ?? 'no');
        if ($phpMode === '' || $phpMode === 'no') {
            return [
                'label' => RivoLang::label('Statisch', 'Static'),
                'icon' => 'fa-regular fa-file-code',
                'tone' => 'gray',
                'tooltip' => RivoLang::label('PHP deaktiviert (statische Auslieferung)', 'PHP disabled (static delivery)'),
            ];
        }

        if ((int) ($record->server_php_id ?? 0) > 0) {
            $name = trim((string) ($record->serverPhp?->name ?? ''));
            $label = $name !== '' ? $name : ('PHP #' . (int) $record->server_php_id);
            if (! str_starts_with(strtolower($label), 'php')) {
                $label = 'PHP ' . $label;
            }

            return [
                'label' => $label,
                'icon' => 'fa-brands fa-php',
                'tone' => 'emerald',
                'tooltip' => $label . ' (' . $phpMode . ')',
            ];
        }

        $sysVersion = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;

        return [
            'label' => 'PHP ' . $sysVersion,
            'icon' => 'fa-brands fa-php',
            'tone' => 'sky',
            'tooltip' => RivoLang::label("System-Standard PHP {$sysVersion} ({$phpMode})", "System Default PHP {$sysVersion} ({$phpMode})"),
        ];
    }

    /**
     * @return array{label: string, sublabel: ?string, icon: string, tone: string, tooltip: string, days_remaining: ?int}
     */
    public static function resolveSslInfo(WebDomain $record, ?WebSiteProfile $profile = null): array
    {
        if (($record->ssl ?? 'n') !== 'y') {
            return [
                'label' => RivoLang::label('Kein SSL', 'No SSL'),
                'sublabel' => null,
                'icon' => 'fa-solid fa-lock-open',
                'tone' => 'gray',
                'tooltip' => RivoLang::label('TLS/SSL ist für diese Website deaktiviert', 'TLS/SSL is disabled for this website'),
                'days_remaining' => null,
            ];
        }

        $isLe = ($record->ssl_letsencrypt ?? 'n') === 'y';
        $domain = strtolower(rtrim(trim((string) ($record->domain ?? '')), '.'));

        // 1. Active live TLS handshake probe on port 443 (cached 5 min)
        $live = $domain !== '' ? self::probeLiveTlsCertificate($domain) : null;
        if (is_array($live) && ($live['status'] ?? '') !== 'unreachable') {
            $status = (string) $live['status'];
            $expiresTs = isset($live['expires_at']) ? (int) $live['expires_at'] : null;
            $issuer = trim((string) ($live['issuer'] ?? 'TLS'));
            $shortIssuer = self::shortenIssuer($issuer, $isLe);

            if ($status === 'valid' && $expiresTs !== null) {
                $days = (int) floor(($expiresTs - time()) / 86400);
                $dateFormatted = date('d.m.Y', $expiresTs);
                $daysText = $days === 1
                    ? RivoLang::label('1 Tag', '1 day')
                    : RivoLang::label("{$days} Tage", "{$days} days");

                $tone = match (true) {
                    $days <= 14 => 'red',
                    $days <= 30 => 'amber',
                    default => 'emerald',
                };

                return [
                    'label' => $daysText,
                    'sublabel' => $shortIssuer,
                    'icon' => $days <= 14 ? 'fa-solid fa-triangle-exclamation' : 'fa-solid fa-shield-halved',
                    'tone' => $tone,
                    'tooltip' => RivoLang::label(
                        "Live-TLS gültig ✓ · Bis {$dateFormatted} ({$issuer})",
                        "Live TLS valid ✓ · Until {$dateFormatted} ({$issuer})"
                    ),
                    'days_remaining' => $days,
                ];
            }

            if ($status === 'expired' && $expiresTs !== null) {
                $dateFormatted = date('d.m.Y', $expiresTs);

                return [
                    'label' => RivoLang::label('Abgelaufen', 'Expired'),
                    'sublabel' => $dateFormatted,
                    'icon' => 'fa-solid fa-triangle-exclamation',
                    'tone' => 'red',
                    'tooltip' => RivoLang::label(
                        "Live-TLS abgelaufen am {$dateFormatted} ({$issuer})",
                        "Live TLS expired on {$dateFormatted} ({$issuer})"
                    ),
                    'days_remaining' => (int) floor(($expiresTs - time()) / 86400),
                ];
            }

            if ($status === 'invalid') {
                $reason = trim((string) ($live['reason'] ?? 'Untrusted or hostname mismatch'));

                return [
                    'label' => RivoLang::label('Ungültig', 'Invalid'),
                    'sublabel' => $shortIssuer,
                    'icon' => 'fa-solid fa-triangle-exclamation',
                    'tone' => 'red',
                    'tooltip' => RivoLang::label(
                        "Live-TLS ungültig: {$reason} ({$issuer})",
                        "Live TLS invalid: {$reason} ({$issuer})"
                    ),
                    'days_remaining' => $expiresTs !== null ? (int) floor(($expiresTs - time()) / 86400) : null,
                ];
            }
        }

        // 2. Fallback: DB certificate / local PEM file expiry
        $expiresTs = self::detectCertificateExpiryTimestamp($record, $profile);

        if ($expiresTs !== null) {
            $days = (int) floor(($expiresTs - time()) / 86400);
            $dateFormatted = date('d.m.Y', $expiresTs);
            $issuerNote = $isLe ? "Let's Encrypt" : 'TLS';

            if ($days < 0) {
                return [
                    'label' => RivoLang::label('Abgelaufen', 'Expired'),
                    'sublabel' => $dateFormatted,
                    'icon' => 'fa-solid fa-triangle-exclamation',
                    'tone' => 'red',
                    'tooltip' => RivoLang::label("Zertifikat abgelaufen am {$dateFormatted} ({$issuerNote})", "Certificate expired on {$dateFormatted} ({$issuerNote})"),
                    'days_remaining' => $days,
                ];
            }

            $daysText = $days === 1
                ? RivoLang::label('1 Tag', '1 day')
                : RivoLang::label("{$days} Tage", "{$days} days");

            $tone = match (true) {
                $days <= 14 => 'red',
                $days <= 30 => 'amber',
                default => 'emerald',
            };

            return [
                'label' => $daysText,
                'sublabel' => $isLe ? 'LE' : 'SSL',
                'icon' => $days <= 14 ? 'fa-solid fa-triangle-exclamation' : 'fa-solid fa-lock',
                'tone' => $tone,
                'tooltip' => RivoLang::label("Gültig bis {$dateFormatted} ({$issuerNote})", "Valid until {$dateFormatted} ({$issuerNote})"),
                'days_remaining' => $days,
            ];
        }

        if ($isLe) {
            return [
                'label' => RivoLang::label('Ausstehend', 'Pending'),
                'sublabel' => 'LE',
                'icon' => 'fa-solid fa-clock',
                'tone' => 'amber',
                'tooltip' => RivoLang::label(
                    "Let's Encrypt aktiviert — noch kein gültiges Live-Zertifikat auf Port 443 erreichbar",
                    "Let's Encrypt enabled — no valid live certificate reachable on port 443 yet"
                ),
                'days_remaining' => null,
            ];
        }

        return [
            'label' => RivoLang::label('Kein Live-Cert', 'No Live Cert'),
            'sublabel' => null,
            'icon' => 'fa-solid fa-triangle-exclamation',
            'tone' => 'amber',
            'tooltip' => RivoLang::label('SSL aktiviert, aber kein gültiges Live-Zertifikat auf Port 443 gefunden', 'SSL enabled, but no valid live certificate found on port 443'),
            'days_remaining' => null,
        ];
    }

    /**
     * @return list<array{label: string, icon: string, tone: string, tooltip: string}>
     */
    public static function resolveActiveFeatures(WebDomain $record, ?WebSiteProfile $profile = null): array
    {
        $profile ??= self::getProfile($record);
        $features = [];

        if (($record->rewrite_to_https ?? 'n') === 'y') {
            $features[] = [
                'label' => 'HTTPS',
                'icon' => 'fa-solid fa-right-left',
                'tone' => 'emerald',
                'tooltip' => RivoLang::label('HTTP → HTTPS Weiterleitung aktiv', 'HTTP → HTTPS redirect active'),
            ];
        }

        if ($profile?->http3_quic_enabled === 'y') {
            $features[] = [
                'label' => 'HTTP/3',
                'icon' => 'fa-solid fa-bolt',
                'tone' => 'sky',
                'tooltip' => RivoLang::label('HTTP/3 (QUIC) aktiviert', 'HTTP/3 (QUIC) enabled'),
            ];
        } elseif ($profile?->http2_enabled === 'y' && ($profile->force_http1 ?? 'n') !== 'y') {
            $features[] = [
                'label' => 'HTTP/2',
                'icon' => 'fa-solid fa-bolt-lightning',
                'tone' => 'sky',
                'tooltip' => RivoLang::label('HTTP/2 aktiviert', 'HTTP/2 enabled'),
            ];
        }

        if ($profile?->brotli_enabled === 'y') {
            $features[] = [
                'label' => 'Brotli',
                'icon' => 'fa-solid fa-file-zipper',
                'tone' => 'indigo',
                'tooltip' => RivoLang::label('Brotli-Komprimierung aktiv', 'Brotli compression active'),
            ];
        }

        if ($profile?->modsecurity_enabled === 'y') {
            $features[] = [
                'label' => 'WAF',
                'icon' => 'fa-solid fa-shield-halved',
                'tone' => 'emerald',
                'tooltip' => RivoLang::label('ModSecurity WAF (OWASP CRS) aktiv', 'ModSecurity WAF (OWASP CRS) active'),
            ];
        }

        if ($profile?->hsts_enabled === 'y') {
            $features[] = [
                'label' => 'HSTS',
                'icon' => 'fa-solid fa-shield',
                'tone' => 'teal',
                'tooltip' => RivoLang::label('HTTP Strict Transport Security aktiv', 'HTTP Strict Transport Security active'),
            ];
        }

        if ($profile?->security_headers_enabled === 'y') {
            $features[] = [
                'label' => 'SecHdr',
                'icon' => 'fa-solid fa-user-shield',
                'tone' => 'slate',
                'tooltip' => RivoLang::label('Security-Header aktiv', 'Security headers active'),
            ];
        }

        if ($profile?->static_cache_enabled === 'y') {
            $ttl = trim((string) ($profile->static_cache_ttl ?? ''));
            $features[] = [
                'label' => 'Cache',
                'icon' => 'fa-solid fa-gauge-high',
                'tone' => 'amber',
                'tooltip' => RivoLang::label('Statisches Caching aktiv', 'Static caching active') . ($ttl !== '' ? " ({$ttl})" : ''),
            ];
        }

        if ($profile?->websocket_enabled === 'y') {
            $features[] = [
                'label' => 'WS',
                'icon' => 'fa-solid fa-plug',
                'tone' => 'violet',
                'tooltip' => RivoLang::label('WebSocket-Upgrade aktiviert', 'WebSocket upgrade enabled'),
            ];
        }

        $statsType = trim((string) ($record->stats_type ?? ''));
        if ($statsType !== '' && $statsType !== 'none') {
            $statsLabel = match (strtolower($statsType)) {
                'goaccess' => 'GoAccess',
                'awstats' => 'AWStats',
                'webalizer' => 'Webalizer',
                default => ucfirst($statsType),
            };
            $features[] = [
                'label' => $statsLabel,
                'icon' => 'fa-solid fa-chart-line',
                'tone' => 'cyan',
                'tooltip' => RivoLang::label('Besucherstatistik: ', 'Web statistics: ') . $statsLabel,
            ];
        }

        $backupInterval = trim((string) ($record->backup_interval ?? ''));
        if ($backupInterval !== '' && $backupInterval !== 'none') {
            $features[] = [
                'label' => 'Backup',
                'icon' => 'fa-solid fa-cloud-arrow-up',
                'tone' => 'emerald',
                'tooltip' => RivoLang::label('Automatisches Backup: ', 'Automated backup: ') . $backupInterval,
            ];
        }

        $redirectType = trim((string) ($record->redirect_type ?? ''));
        if ($redirectType !== '' && $redirectType !== 'no') {
            $features[] = [
                'label' => 'Redirect',
                'icon' => 'fa-solid fa-share',
                'tone' => 'amber',
                'tooltip' => RivoLang::label('Weiterleitung aktiv: ', 'Redirect active: ') . trim((string) ($record->redirect_path ?? $redirectType)),
            ];
        }

        return $features;
    }

    public static function renderBadge(string $label, string $icon, string $tone, string $tooltip = '', ?string $sublabel = null): HtmlString
    {
        $safeTone = preg_replace('/[^a-z]/', '', $tone) ?: 'gray';
        $titleAttr = $tooltip !== '' ? ' title="' . e($tooltip) . '"' : '';
        $subHtml = $sublabel !== null && $sublabel !== ''
            ? ' <span style="opacity:0.75;font-size:10px;margin-left:2px;">· ' . e($sublabel) . '</span>'
            : '';

        return new HtmlString(
            '<span class="rivo-fa-badge rivo-tone-' . $safeTone . '"' . $titleAttr . '>'
            . '<i class="' . e($icon) . '" aria-hidden="true" style="font-size:11px;"></i>'
            . '<span>' . e($label) . '</span>'
            . $subHtml
            . '</span>'
        );
    }

    /**
     * @param  list<array{label: string, icon: string, tone: string, tooltip: string}>  $features
     */
    public static function renderFeatureList(array $features): HtmlString
    {
        if ($features === []) {
            return new HtmlString('<span style="color:#94a3b8;font-size:12px;">—</span>');
        }

        $chips = [];
        foreach ($features as $f) {
            $safeTone = preg_replace('/[^a-z]/', '', $f['tone']) ?: 'gray';
            $chips[] = '<span class="rivo-fa-chip rivo-tone-' . $safeTone . '" title="' . e($f['tooltip']) . '">'
                . '<i class="' . e($f['icon']) . '" aria-hidden="true" style="font-size:10px;"></i>'
                . e($f['label'])
                . '</span>';
        }

        return new HtmlString('<div style="display:flex;flex-wrap:wrap;gap:4px;max-width:340px;">' . implode('', $chips) . '</div>');
    }

    public static function renderDomainCell(WebDomain $record, ?WebSiteProfile $profile = null): HtmlString
    {
        $profile ??= self::getProfile($record);
        $domain = ltrim((string) ($record->domain ?? ''), '/');
        $isActive = ($record->active ?? 'n') === 'y';
        $redirectType = trim((string) ($record->redirect_type ?? ''));
        $redirectPath = trim((string) ($record->redirect_path ?? ''));
        $isProxy = $profile?->web_stack === 'app_proxy' || strtolower($redirectType) === 'proxy';
        $isRedirect = ! $isProxy && $redirectType !== '' && strtolower($redirectType) !== 'no';
        $type = (string) ($record->type ?? 'vhost');
        $isChild = $type !== 'vhost';
        $parentName = $isChild && (int) ($record->parent_domain_id ?? 0) > 0
            ? trim((string) ($record->parentDomain?->domain ?? ''))
            : '';

        $treePrefix = $isChild
            ? '<span style="display:inline-flex;align-items:center;padding-left:18px;color:#94a3b8;font-family:ui-monospace,monospace;font-size:13px;user-select:none;" aria-hidden="true">└─</span>'
            : '';

        $proxyTarget = trim((string) ($profile?->proxy_target_url ?? $redirectPath));
        $redirectTooltip = RivoLang::label('Weiterleitung', 'Redirect')
            . ($redirectPath !== '' ? ' → ' . $redirectPath : '');
        $proxyTooltip = 'Reverse Proxy' . ($proxyTarget !== '' ? ' → ' . $proxyTarget : '');

        if ($isProxy) {
            $leadIcon = '<i class="fa-solid fa-shuffle" style="color:#7c3aed;font-size:13px;" title="' . e($proxyTooltip) . '"></i>';
        } elseif ($isRedirect && ! $isChild) {
            $leadIcon = '<i class="fa-solid fa-share" style="color:#d97706;font-size:13px;" title="' . e($redirectTooltip) . '"></i>';
        } elseif ($isChild) {
            $leadIcon = '<i class="fa-solid ' . (str_contains($type, 'alias') ? 'fa-link' : 'fa-code-branch') . '" style="color:' . (str_contains($type, 'alias') ? '#6366f1' : '#0284c7') . ';font-size:12px;"></i>';
        } else {
            $leadIcon = '<i class="fa-solid fa-globe" style="color:' . ($isActive ? '#059669' : '#94a3b8') . ';font-size:13px;" title="Website"></i>';
        }

        $statusDot = $isActive
            ? '<i class="fa-solid fa-circle-check" style="color:#10b981;font-size:11px;" title="' . e(RivoLang::label('Aktiv', 'Active')) . '"></i>'
            : '<i class="fa-solid fa-circle-pause" style="color:#94a3b8;font-size:11px;" title="' . e(RivoLang::label('Inaktiv', 'Inactive')) . '"></i>';

        $typeBadge = '';
        if ($isChild) {
            $isAlias = str_contains($type, 'alias');
            $badgeBg = $isAlias ? 'rgba(99,102,241,0.14)' : 'rgba(14,165,233,0.14)';
            $badgeFg = $isAlias ? '#6366f1' : '#0284c7';
            $badgeText = match ($type) {
                'alias' => 'Alias',
                'vhostalias' => 'VHost-Alias',
                'subdomain' => 'Subdomain',
                'vhostsubdomain' => 'VHost-Subdomain',
                default => $type,
            };
            $parentHint = $parentName !== '' ? ' → ' . $parentName : '';
            $typeBadge = '<span style="font-size:10.5px;font-weight:600;color:' . $badgeFg . ';background:' . $badgeBg . ';padding:1px 6px;border-radius:999px;" title="' . e($badgeText . $parentHint) . '">' . e($badgeText) . '</span>';
        } elseif ($isProxy) {
            $typeBadge = '<span style="font-size:10.5px;font-weight:600;color:#7c3aed;background:rgba(124,58,237,0.14);padding:1px 6px;border-radius:999px;" title="' . e($proxyTooltip) . '">Proxy</span>';
        } elseif ($isRedirect) {
            $codeLabel = str_contains($redirectType, '301') ? '301' : 'Redirect';
            $typeBadge = '<span style="font-size:10.5px;font-weight:600;color:#b45309;background:rgba(245,158,11,0.16);padding:1px 6px;border-radius:999px;" title="' . e($redirectTooltip) . '">→ ' . e($codeLabel) . '</span>';
        }

        $url = 'https://' . $domain;
        $fontWeight = $isChild ? '500' : '700';

        return new HtmlString(
            '<div style="display:inline-flex;align-items:center;gap:7px;">'
            . $treePrefix
            . $leadIcon
            . '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer" style="font-weight:' . $fontWeight . ';text-decoration:none;display:inline-flex;align-items:center;gap:5px;">'
            . '<span>' . e($domain) . '</span>'
            . '<i class="fa-solid fa-arrow-up-right-from-square" style="font-size:10px;opacity:0.55;"></i>'
            . '</a>'
            . $statusDot
            . $typeBadge
            . '</div>'
        );
    }

    public static function clearLiveTlsCache(?string $domain = null): void
    {
        if ($domain !== null && $domain !== '') {
            $clean = strtolower(rtrim(trim($domain), '.'));
            Cache::forget('rivo:tls-probe:' . $clean);
            Cache::forget('rivocp:live_web_features:' . sha1($clean));

            return;
        }

        foreach (WebDomain::withoutGlobalScopes()->pluck('domain') as $dom) {
            $d = strtolower(rtrim(trim((string) $dom), '.'));
            if ($d !== '') {
                Cache::forget('rivo:tls-probe:' . $d);
            }
        }
    }

    /**
     * Actively probes a domain's live TLS certificate on port 443 with SNI & full chain/hostname verification.
     *
     * @return array{status: string, expires_at: ?int, issuer: string, reason: ?string}
     */
    public static function probeLiveTlsCertificate(string $domain): array
    {
        $domain = strtolower(rtrim(trim($domain), '.'));
        if (
            $domain === ''
            || filter_var($domain, FILTER_VALIDATE_IP) !== false
            || ! preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+$/', $domain)
        ) {
            return ['status' => 'unreachable', 'expires_at' => null, 'issuer' => '', 'reason' => 'Invalid hostname'];
        }

        $cacheKey = "rivo:tls-probe:{$domain}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $result = (static function () use ($domain): array {
            if (! function_exists('stream_socket_client') || ! function_exists('openssl_x509_parse')) {
                return ['status' => 'unreachable', 'expires_at' => null, 'issuer' => '', 'reason' => 'OpenSSL unavailable'];
            }

            // 1. Strict verified TLS handshake (CA chain + hostname + SNI)
            $strictCtx = stream_context_create([
                'ssl' => [
                    'capture_peer_cert' => true,
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                    'SNI_enabled' => true,
                    'peer_name' => $domain,
                ],
            ]);

            $errno = 0;
            $errstr = '';
            $stream = @stream_socket_client(
                "ssl://{$domain}:443",
                $errno,
                $errstr,
                2.0,
                STREAM_CLIENT_CONNECT,
                $strictCtx
            );

            if (is_resource($stream)) {
                $params = stream_context_get_params($stream);
                fclose($stream);
                $cert = $params['options']['ssl']['peer_certificate'] ?? null;
                $parsed = $cert ? @openssl_x509_parse($cert) : null;
                if (is_array($parsed) && isset($parsed['validTo_time_t'])) {
                    $exp = (int) $parsed['validTo_time_t'];
                    $issuer = (string) ($parsed['issuer']['O'] ?? $parsed['issuer']['CN'] ?? 'TLS');

                    return [
                        'status' => $exp >= time() ? 'valid' : 'expired',
                        'expires_at' => $exp,
                        'issuer' => $issuer,
                        'reason' => null,
                    ];
                }
            }

            // 2. Fallback unverified handshake to inspect exact failure (expired, self-signed, hostname mismatch)
            $relaxedCtx = stream_context_create([
                'ssl' => [
                    'capture_peer_cert' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                    'SNI_enabled' => true,
                    'peer_name' => $domain,
                ],
            ]);

            $stream2 = @stream_socket_client(
                "ssl://{$domain}:443",
                $errno,
                $errstr,
                1.5,
                STREAM_CLIENT_CONNECT,
                $relaxedCtx
            );

            if (is_resource($stream2)) {
                $params = stream_context_get_params($stream2);
                fclose($stream2);
                $cert = $params['options']['ssl']['peer_certificate'] ?? null;
                $parsed = $cert ? @openssl_x509_parse($cert) : null;
                if (is_array($parsed)) {
                    $exp = isset($parsed['validTo_time_t']) ? (int) $parsed['validTo_time_t'] : null;
                    $issuer = (string) ($parsed['issuer']['O'] ?? $parsed['issuer']['CN'] ?? 'Unknown');
                    $subjectCn = (string) ($parsed['subject']['CN'] ?? '');

                    if ($exp !== null && $exp < time()) {
                        return [
                            'status' => 'expired',
                            'expires_at' => $exp,
                            'issuer' => $issuer,
                            'reason' => 'Certificate expired',
                        ];
                    }

                    $reason = $subjectCn !== '' && stripos($subjectCn, $domain) === false
                        ? "CN={$subjectCn} ≠ {$domain}"
                        : 'Untrusted / self-signed certificate';

                    return [
                        'status' => 'invalid',
                        'expires_at' => $exp,
                        'issuer' => $issuer,
                        'reason' => $reason,
                    ];
                }
            }

            return ['status' => 'unreachable', 'expires_at' => null, 'issuer' => '', 'reason' => $errstr ?: 'Port 443 unreachable'];
        })();

        // Cache valid certificates for 5 minutes, but keep negative results short (10s)
        // so newly issued Let's Encrypt certificates flip to green automatically.
        $ttl = ($result['status'] ?? '') === 'valid' ? 300 : 10;
        Cache::put($cacheKey, $result, $ttl);

        return $result;
    }

    private static function shortenIssuer(string $issuer, bool $isLe): string
    {
        $low = strtolower($issuer);

        return match (true) {
            str_contains($low, "let's encrypt") || str_contains($low, 'letsencrypt') => 'LE',
            str_contains($low, 'google trust') => 'GTS',
            str_contains($low, 'cloudflare') => 'CF',
            str_contains($low, 'zerossl') => 'ZeroSSL',
            str_contains($low, 'sectigo') => 'Sectigo',
            str_contains($low, 'digicert') => 'DigiCert',
            default => $isLe ? 'LE' : 'TLS',
        };
    }

    private static function detectCertificateExpiryTimestamp(WebDomain $record, ?WebSiteProfile $profile = null): ?int
    {
        $profile ??= self::getProfile($record);

        // 1. Linked or domain-matched rivo_certificates row
        if (self::$hasCertificatesTable === null) {
            self::$hasCertificatesTable = Schema::hasTable('rivo_certificates');
        }

        if (self::$hasCertificatesTable) {
            $cert = $profile?->relationLoaded('certificate')
                ? $profile->getRelation('certificate')
                : ($profile?->certificate_id ? Certificate::query()->find($profile->certificate_id) : null);

            if (! $cert && filled($record->domain)) {
                $cert = Certificate::query()
                    ->where('domain', $record->domain)
                    ->whereNotNull('expires_at')
                    ->orderByDesc('expires_at')
                    ->first();
            }

            if ($cert && filled($cert->expires_at)) {
                $ts = strtotime((string) $cert->expires_at);
                if ($ts !== false && $ts > 0) {
                    return $ts;
                }
            }

            foreach ([$cert?->fullchain_path, $cert?->cert_path] as $certFile) {
                $ts = self::parseCertFileExpiry($certFile);
                if ($ts !== null) {
                    return $ts;
                }
            }
        }

        // 2. PEM stored directly in web_domain.ssl_cert
        $pem = trim((string) ($record->ssl_cert ?? ''));
        if ($pem !== '' && str_contains($pem, 'BEGIN CERTIFICATE')) {
            $ts = self::parsePemExpiry($pem);
            if ($ts !== null) {
                return $ts;
            }
        }

        // 3. Standard readable certificate paths on Linux
        if (PHP_OS_FAMILY !== 'Windows' && filled($record->domain)) {
            $domain = preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $record->domain) ?? '';
            if ($domain !== '') {
                $candidates = [];
                $docRoot = rtrim((string) ($record->document_root ?? ''), '/');
                if ($docRoot !== '') {
                    $candidates[] = "{$docRoot}/ssl/{$domain}-le.crt";
                    $candidates[] = "{$docRoot}/ssl/{$domain}.crt";
                }
                $candidates[] = "/etc/letsencrypt/live/{$domain}/fullchain.pem";
                $candidates[] = "/etc/letsencrypt/live/{$domain}/cert.pem";

                foreach ($candidates as $path) {
                    $ts = self::parseCertFileExpiry($path);
                    if ($ts !== null) {
                        return $ts;
                    }
                }
            }
        }

        return null;
    }

    private static function parseCertFileExpiry(?string $path): ?int
    {
        if (! is_string($path) || $path === '' || ! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $pem = @file_get_contents($path);
        if (! is_string($pem) || $pem === '') {
            return null;
        }

        return self::parsePemExpiry($pem);
    }

    private static function parsePemExpiry(string $pem): ?int
    {
        if (! function_exists('openssl_x509_parse')) {
            return null;
        }

        $parsed = @openssl_x509_parse($pem);
        if (is_array($parsed) && isset($parsed['validTo_time_t']) && is_numeric($parsed['validTo_time_t'])) {
            return (int) $parsed['validTo_time_t'];
        }

        return null;
    }

    /**
     * Resolve Mail-TLS / SSL certificate status and remaining days for a MailDomain
     * (checks rivo_certificates, matching WebDomain LE cert, and central Postfix/Dovecot TLS cert).
     *
     * @return array{label: string, sublabel: ?string, icon: string, tone: string, tooltip: string, days_remaining: ?int}
     */
    public static function resolveMailSslInfo(\App\Models\MailDomain $record): array
    {
        $domain = strtolower(rtrim(trim((string) ($record->domain ?? '')), '.'));
        $expiresTs = null;
        $sourceLabel = 'TLS';

        if (Schema::hasTable('rivo_certificates') && $domain !== '') {
            $cert = Certificate::query()
                ->where(function ($q) use ($domain): void {
                    $q->where('domain', $domain)
                        ->orWhere('domain', 'mail.' . $domain)
                        ->orWhere('bind_mail', 'y');
                })
                ->whereNotNull('expires_at')
                ->orderByDesc('expires_at')
                ->first();

            if ($cert && filled($cert->expires_at)) {
                $ts = strtotime((string) $cert->expires_at);
                if ($ts !== false && $ts > 0) {
                    $expiresTs = $ts;
                    $sourceLabel = ($cert->acme_provider ?? '') === 'letsencrypt' ? 'LE' : 'TLS';
                }
            }
        }

        if ($expiresTs === null && PHP_OS_FAMILY !== 'Windows') {
            $candidates = [];
            if ($domain !== '') {
                $web = WebDomain::withoutGlobalScopes()->where('domain', $domain)->first();
                $docRoot = rtrim((string) ($web?->document_root ?? ''), '/');
                if ($docRoot !== '') {
                    $candidates[] = [$docRoot . "/ssl/{$domain}-le.crt", 'LE'];
                    $candidates[] = [$docRoot . "/ssl/{$domain}.crt", 'SSL'];
                }
                $candidates[] = ["/etc/letsencrypt/live/{$domain}/fullchain.pem", 'LE'];
                $candidates[] = ["/etc/letsencrypt/live/mail.{$domain}/fullchain.pem", 'LE'];
            }
            // Central Postfix / Dovecot STARTTLS/SMTPS/IMAPS certificate
            $candidates[] = ['/etc/postfix/smtpd.cert', 'Mail-TLS'];
            $candidates[] = ['/usr/local/rivocp/interface/ssl/rivoserver.crt', 'Mail-TLS'];

            foreach ($candidates as [$path, $src]) {
                $ts = self::parseCertFileExpiry($path);
                if ($ts !== null) {
                    $expiresTs = $ts;
                    $sourceLabel = $src;
                    break;
                }
            }
        }

        if ($expiresTs === null) {
            return [
                'label' => RivoLang::label('Kein SSL', 'No SSL'),
                'sublabel' => null,
                'icon' => 'fa-solid fa-lock-open',
                'tone' => 'gray',
                'tooltip' => RivoLang::label('Kein lesbares Mail-TLS-Zertifikat gefunden', 'No readable mail TLS certificate found'),
                'days_remaining' => null,
            ];
        }

        $days = (int) floor(($expiresTs - time()) / 86400);
        $dateFormatted = date('d.m.Y', $expiresTs);

        if ($days < 0) {
            return [
                'label' => RivoLang::label('Abgelaufen', 'Expired'),
                'sublabel' => $dateFormatted,
                'icon' => 'fa-solid fa-triangle-exclamation',
                'tone' => 'red',
                'tooltip' => RivoLang::label("Mail-TLS-Zertifikat abgelaufen am {$dateFormatted}", "Mail TLS certificate expired on {$dateFormatted}"),
                'days_remaining' => $days,
            ];
        }

        $daysText = $days === 1
            ? RivoLang::label('1 Tag', '1 day')
            : RivoLang::label("{$days} Tage", "{$days} days");

        $tone = match (true) {
            $days <= 14 => 'red',
            $days <= 30 => 'amber',
            default => 'emerald',
        };

        return [
            'label' => $daysText,
            'sublabel' => $sourceLabel,
            'icon' => $days <= 14 ? 'fa-solid fa-triangle-exclamation' : 'fa-solid fa-lock',
            'tone' => $tone,
            'tooltip' => RivoLang::label("Mail-TLS gültig bis {$dateFormatted} ({$sourceLabel})", "Mail TLS valid until {$dateFormatted} ({$sourceLabel})"),
            'days_remaining' => $days,
        ];
    }

    /**
     * Live-probe HTTP->HTTPS redirect (port 80), HTTP/2, HTTP/3 (Alt-Svc), HSTS, and Security Headers (port 443).
     *
     * @return array{
     *   checked: bool,
     *   https_ok: bool,
     *   https_detail: string,
     *   redirect_ok: bool,
     *   redirect_detail: string,
     *   http2_ok: bool,
     *   http3_ok: bool,
     *   hsts_ok: bool,
     *   headers_count: int,
     *   headers_detail: string
     * }
     */
    public static function probeLiveWebFeatures(string $domain, bool $forceRefresh = false): array
    {
        $clean = strtolower(rtrim(trim($domain), '.'));
        $empty = [
            'checked' => false,
            'https_ok' => false,
            'https_detail' => '—',
            'redirect_ok' => false,
            'redirect_detail' => '—',
            'http2_ok' => false,
            'http3_ok' => false,
            'hsts_ok' => false,
            'headers_count' => 0,
            'headers_detail' => '0/5',
        ];
        if ($clean === '' || ! str_contains($clean, '.') || str_starts_with($clean, '*') || PHP_OS_FAMILY === 'Windows') {
            return $empty;
        }

        $cacheKey = 'rivocp:live_web_features:' . sha1($clean);
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($clean, $empty): array {
            $res = $empty;
            $res['checked'] = true;

            $tls = self::probeLiveTlsCertificate($clean);
            if (($tls['status'] ?? '') === 'valid') {
                $res['https_ok'] = true;
                $days = isset($tls['expires_at']) && is_int($tls['expires_at'])
                    ? max(0, (int) floor(($tls['expires_at'] - time()) / 86400))
                    : 0;
                $res['https_detail'] = $days . 'd · ' . ((string) ($tls['issuer'] ?? '') ?: 'TLS');
            } else {
                $res['https_detail'] = (string) (($tls['reason'] ?? '') ?: 'TLS Fehler');
            }

            // 1. Port 80 HTTP -> HTTPS redirect probe (no follow)
            $escHost = escapeshellarg('http://' . $clean . '/');
            $httpOut = (string) \rivo_shell_exec("curl -sSI --max-time 3 {$escHost} 2>/dev/null");
            if ($httpOut !== '') {
                $code = 0;
                if (preg_match('/^HTTP\/[\d.]+\s+(\d{3})/im', $httpOut, $m)) {
                    $code = (int) $m[1];
                }
                $loc = '';
                if (preg_match('/^location:\s*(\S+)/im', $httpOut, $lm)) {
                    $loc = trim($lm[1]);
                }
                if (in_array($code, [301, 302, 307, 308], true) && str_starts_with(strtolower($loc), 'https://')) {
                    $res['redirect_ok'] = true;
                    $res['redirect_detail'] = "HTTP {$code} → HTTPS";
                } else {
                    $res['redirect_detail'] = $code > 0 ? "HTTP {$code} (kein Redirect)" : 'Port 80 nicht erreichbar';
                }
            } else {
                $res['redirect_detail'] = 'Port 80 nicht erreichbar';
            }

            // 2. Port 443 HTTPS headers + HTTP/2 + HTTP/3 (Alt-Svc) + HSTS + Security Headers
            $escHttps = escapeshellarg('https://' . $clean . '/');
            $httpsOut = (string) \rivo_shell_exec("curl -sSI --http2 --max-time 4 {$escHttps} 2>/dev/null");
            if ($httpsOut !== '') {
                if (preg_match('/^HTTP\/2(\.0)?\s+\d{3}/im', $httpsOut)) {
                    $res['http2_ok'] = true;
                }
                if (preg_match('/^alt-svc:.*h3/im', $httpsOut)) {
                    $res['http3_ok'] = true;
                }
                if (preg_match('/^strict-transport-security:/im', $httpsOut)) {
                    $res['hsts_ok'] = true;
                }

                $found = [];
                if (preg_match('/^x-content-type-options:/im', $httpsOut)) {
                    $found[] = 'XCTO';
                }
                if (preg_match('/^x-frame-options:/im', $httpsOut) || preg_match('/^content-security-policy:.*frame-ancestors/im', $httpsOut)) {
                    $found[] = 'XFO';
                }
                if (preg_match('/^referrer-policy:/im', $httpsOut)) {
                    $found[] = 'Referrer';
                }
                if (preg_match('/^permissions-policy:/im', $httpsOut)) {
                    $found[] = 'Permissions';
                }
                if (preg_match('/^content-security-policy:/im', $httpsOut)) {
                    $found[] = 'CSP';
                }
                $res['headers_count'] = count($found);
                $res['headers_detail'] = count($found) . '/5' . ($found !== [] ? ' (' . implode(', ', $found) . ')' : '');
            }

            return $res;
        });
    }

    /**
     * Render compact live status-light pills for the Website SSL & Security tab.
     */
    public static function renderLiveFeatureLightsHtml(?WebDomain $record): HtmlString
    {
        if (! $record || trim((string) ($record->domain ?? '')) === '') {
            return new HtmlString('<div class="text-xs text-gray-500">' . e(RivoLang::label('Live-Statusleuchten erscheinen nach dem Anlegen der Domain.', 'Live status lights appear once the domain is created.')) . '</div>');
        }

        $profile = self::getProfile($record);
        $probe = self::probeLiveWebFeatures((string) $record->domain);

        $sslOn = ($record->ssl ?? 'n') === 'y';
        $redirOn = ($record->rewrite_to_https ?? 'n') === 'y';
        $h2On = ($record->enable_spdy ?? 'y') === 'y';
        $h3On = ($profile?->http3_quic_enabled ?? (WebServerDetector::isHttp3Supported() ? 'y' : 'n')) === 'y';
        $hstsOn = ($profile?->hsts_enabled ?? 'y') === 'y';
        $hdrOn = ($profile?->security_headers_enabled ?? 'y') === 'y';

        $state = static function (bool $configured, bool $liveOk, string $liveText, string $offText): array {
            if ($liveOk) {
                return ['dot' => '#10b981', 'bg' => 'rgba(16,185,129,0.12)', 'border' => 'rgba(16,185,129,0.35)', 'text' => '#059669', 'status' => $liveText];
            }
            if ($configured) {
                return ['dot' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.12)', 'border' => 'rgba(245,158,11,0.35)', 'text' => '#d97706', 'status' => $liveText];
            }

            return ['dot' => '#94a3b8', 'bg' => 'rgba(148,163,184,0.10)', 'border' => 'rgba(148,163,184,0.28)', 'text' => '#64748b', 'status' => $offText];
        };

        $items = [
            ['label' => 'HTTPS / TLS', 'info' => $state($sslOn, $probe['https_ok'], $probe['https_detail'], 'Aus')],
            ['label' => 'HTTP → HTTPS', 'info' => $state($redirOn, $probe['redirect_ok'], $probe['redirect_detail'], 'Deaktiviert')],
            ['label' => 'HTTP/2', 'info' => $state($h2On, $probe['http2_ok'], $probe['http2_ok'] ? 'Live aktiv' : 'Nicht erkannt', 'Aus')],
            ['label' => 'HTTP/3 (QUIC)', 'info' => $state($h3On, $probe['http3_ok'], $probe['http3_ok'] ? 'Alt-Svc h3 aktiv' : 'Nicht erkannt', 'Aus')],
            ['label' => 'HSTS', 'info' => $state($hstsOn, $probe['hsts_ok'], $probe['hsts_ok'] ? 'Live aktiv' : 'Header fehlt', 'Aus')],
            ['label' => 'Security-Header', 'info' => $state($hdrOn, $probe['headers_count'] >= 3, $probe['headers_detail'], 'Aus')],
        ];

        $pills = '';
        foreach ($items as $item) {
            $i = $item['info'];
            $pills .= '<div style="display:inline-flex;align-items:center;gap:7px;padding:6px 11px;border-radius:10px;border:1px solid ' . $i['border'] . ';background:' . $i['bg'] . ';font-size:12px;">'
                . '<span style="width:9px;height:9px;border-radius:999px;background:' . $i['dot'] . ';box-shadow:0 0 0 3px ' . $i['bg'] . ';flex-shrink:0;"></span>'
                . '<span style="font-weight:700;">' . e($item['label']) . '</span>'
                . '<span style="font-size:11px;opacity:0.85;font-family:ui-monospace,monospace;">' . e($i['status']) . '</span>'
                . '</div>';
        }

        return new HtmlString(
            '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">' . $pills . '</div>'
        );
    }

    /**
     * Render high-contrast, clutter-free security & protocol chips (only active features shown) for the Websites table.
     */
    public static function renderSecurityChipsHtml(WebDomain $record): HtmlString
    {
        $profile = self::getProfile($record);
        $sslOn = ($record->ssl ?? 'n') === 'y';
        $redirOn = ($record->rewrite_to_https ?? 'n') === 'y';
        $h3On = $sslOn && (($profile?->http3_quic_enabled ?? (WebServerDetector::isHttp3Supported() ? 'y' : 'n')) === 'y');
        $h2On = $sslOn && (($record->enable_spdy ?? 'y') === 'y') && (($profile?->force_http1 ?? 'n') !== 'y');
        $hstsOn = $sslOn && (($profile?->hsts_enabled ?? 'y') === 'y');
        $botsOn = ($record->block_bad_bots ?? 'n') === 'y';
        $wafOn = ($profile?->modsecurity_enabled ?? 'n') === 'y';
        $redirPath = trim((string) ($record->redirect_path ?? ''));
        $redirType = trim((string) ($record->redirect_type ?? ''));

        $chips = [];
        if ($redirOn) {
            $chips[] = ['label' => 'HTTP → HTTPS', 'bg' => '#10b981', 'title' => RivoLang::label('Automatische 301-Weiterleitung auf HTTPS aktiv', 'Automatic 301 HTTP → HTTPS redirect active')];
        }
        if ($hstsOn) {
            $chips[] = ['label' => 'HSTS', 'bg' => '#059669', 'title' => 'HTTP Strict Transport Security (HSTS)'];
        }
        if ($h3On) {
            $chips[] = ['label' => 'HTTP/3', 'bg' => '#0284c7', 'title' => 'HTTP/3 (QUIC) & HTTP/2'];
        } elseif ($h2On) {
            $chips[] = ['label' => 'HTTP/2', 'bg' => '#0ea5e9', 'title' => 'HTTP/2 Multiplexing'];
        }
        if ($botsOn) {
            $chips[] = ['label' => 'Bots', 'bg' => '#7c3aed', 'title' => RivoLang::label('Bad-Bot & AI-Scraper Blocker aktiv', 'Bad-Bot & AI-Scraper blocker active')];
        }
        if ($wafOn) {
            $chips[] = ['label' => 'WAF', 'bg' => '#0d9488', 'title' => 'ModSecurity WAF (OWASP CRS)'];
        }
        if ($redirPath !== '' && $redirType !== '') {
            $chips[] = ['label' => '→ ' . strtoupper(str_replace('R=', '', $redirType)), 'bg' => '#d97706', 'title' => RivoLang::label('Weiterleitung nach ', 'Redirect to ') . $redirPath];
        }

        if ($chips === []) {
            return new HtmlString('<span style="font-size:11.5px;color:#94a3b8;">—</span>');
        }

        $html = '';
        foreach ($chips as $c) {
            $html .= '<span title="' . e($c['title']) . '" style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;background:' . $c['bg'] . ';color:#ffffff;font-size:11px;font-weight:700;letter-spacing:0.01em;line-height:1.45;white-space:nowrap;">'
                . e($c['label'])
                . '</span>';
        }

        return new HtmlString('<div style="display:inline-flex;align-items:center;gap:4px;flex-wrap:wrap;">' . $html . '</div>');
    }

    /**
     * Render a compact, modern status-icon bar for the Websites table (colored = active, muted = inactive, tooltip on hover).
     */
    public static function renderFeatureIconsHtml(WebDomain $record): HtmlString
    {
        $profile = self::getProfile($record);
        $sslOn = ($record->ssl ?? 'n') === 'y';
        $redirOn = ($record->rewrite_to_https ?? 'n') === 'y';
        $h3On = $sslOn && (($profile?->http3_quic_enabled ?? (WebServerDetector::isHttp3Supported() ? 'y' : 'n')) === 'y');
        $h2On = $sslOn && (($record->enable_spdy ?? 'y') === 'y') && (($profile?->force_http1 ?? 'n') !== 'y');
        $hstsOn = $sslOn && (($profile?->hsts_enabled ?? 'y') === 'y');
        $hdrOn = $sslOn && (($profile?->security_headers_enabled ?? 'y') === 'y');
        $botsOn = ($record->block_bad_bots ?? 'n') === 'y';
        $statsOn = in_array(strtolower((string) ($record->stats_type ?? '')), ['goaccess', 'awstats', 'webalizer'], true);
        $hasCustomRedirect = trim((string) ($record->redirect_path ?? '')) !== '' && trim((string) ($record->redirect_type ?? '')) !== '';

        $icons = [
            [
                'icon' => 'fa-solid fa-right-left',
                'on' => $redirOn,
                'color' => '#059669',
                'bg' => 'rgba(16,185,129,0.14)',
                'border' => 'rgba(16,185,129,0.35)',
                'title' => $redirOn
                    ? RivoLang::label('HTTP → HTTPS (301) aktiv', 'HTTP → HTTPS (301) active')
                    : RivoLang::label('HTTP → HTTPS (301) deaktiviert', 'HTTP → HTTPS (301) disabled'),
            ],
            [
                'icon' => 'fa-solid fa-bolt',
                'on' => $h3On || $h2On,
                'color' => '#0284c7',
                'bg' => 'rgba(14,165,233,0.14)',
                'border' => 'rgba(14,165,233,0.35)',
                'title' => $h3On
                    ? 'HTTP/3 (QUIC) & HTTP/2 aktiv'
                    : ($h2On ? 'HTTP/2 aktiv' : 'HTTP/1.1'),
            ],
            [
                'icon' => 'fa-solid fa-shield-halved',
                'on' => $hstsOn,
                'color' => '#0d9488',
                'bg' => 'rgba(20,184,166,0.14)',
                'border' => 'rgba(20,184,166,0.35)',
                'title' => $hstsOn
                    ? RivoLang::label('HSTS aktiv', 'HSTS active')
                    : RivoLang::label('HSTS deaktiviert', 'HSTS disabled'),
            ],
            [
                'icon' => 'fa-solid fa-user-shield',
                'on' => $hdrOn,
                'color' => '#4f46e5',
                'bg' => 'rgba(99,102,241,0.14)',
                'border' => 'rgba(99,102,241,0.35)',
                'title' => $hdrOn
                    ? RivoLang::label('Security-Header aktiv', 'Security headers active')
                    : RivoLang::label('Security-Header deaktiviert', 'Security headers disabled'),
            ],
            [
                'icon' => 'fa-solid fa-robot',
                'on' => $botsOn,
                'color' => '#7c3aed',
                'bg' => 'rgba(139,92,246,0.14)',
                'border' => 'rgba(139,92,246,0.35)',
                'title' => $botsOn
                    ? RivoLang::label('Bad-Bot & AI-Scraper Blocker aktiv', 'Bad-Bot & AI-Scraper blocker active')
                    : RivoLang::label('Bad-Bot Blocker deaktiviert', 'Bad-Bot blocker disabled'),
            ],
            [
                'icon' => 'fa-solid fa-chart-line',
                'on' => $statsOn,
                'color' => '#0369a1',
                'bg' => 'rgba(2,132,199,0.12)',
                'border' => 'rgba(2,132,199,0.3)',
                'title' => $statsOn
                    ? RivoLang::label('Web-Statistiken aktiv (' . $record->stats_type . ')', 'Web stats active (' . $record->stats_type . ')')
                    : RivoLang::label('Web-Statistiken deaktiviert', 'Web stats disabled'),
            ],
        ];

        if ($hasCustomRedirect) {
            $icons[] = [
                'icon' => 'fa-solid fa-share',
                'on' => true,
                'color' => '#d97706',
                'bg' => 'rgba(245,158,11,0.14)',
                'border' => 'rgba(245,158,11,0.35)',
                'title' => RivoLang::label('Weiterleitung → ' . $record->redirect_path, 'Redirect → ' . $record->redirect_path),
            ];
        }

        $html = '';
        foreach ($icons as $ic) {
            if ($ic['on']) {
                $style = 'background:' . $ic['bg'] . ';color:' . $ic['color'] . ';border:1px solid ' . $ic['border'] . ';';
            } else {
                $style = 'background:rgba(148,163,184,0.08);color:#94a3b8;border:1px solid rgba(148,163,184,0.2);opacity:0.48;';
            }
            $html .= '<span title="' . e($ic['title']) . '" style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:7px;font-size:11.5px;' . $style . '">'
                . '<i class="' . e($ic['icon']) . '"></i>'
                . '</span>';
        }

        return new HtmlString('<div style="display:inline-flex;align-items:center;gap:5px;flex-wrap:wrap;">' . $html . '</div>');
    }
}
