<?php

namespace RivoCP\AppInstaller\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AppCatalog
{
    public const REGISTRY_URL = 'https://raw.githubusercontent.com/RivoCP/registry/main/apps.json';

    private const CACHE_KEY = 'rivocp.app_installer.catalog.v1';

    /**
     * Curated catalog of 1-click PHP web applications, loaded from RivoCP/registry with built-in fallback.
     *
     * @return array<string, array{
     *   name: string,
     *   category: string,
     *   version: string,
     *   min_php: string,
     *   vhost_profile: string,
     *   needs_db: bool,
     *   admin_path: string,
     *   source_type: string,
     *   source_url: string,
     *   composer_package: string,
     *   github_repo: string,
     *   github_asset_pattern: string,
     *   summary: string
     * }>
     */
    public static function all(): array
    {
        try {
            $remote = Cache::remember(self::CACHE_KEY, now()->addHours(6), static function (): ?array {
                return self::fetchRemote();
            });
            if (is_array($remote) && $remote !== []) {
                return array_merge(self::defaults(), $remote);
            }
        } catch (\Throwable) {
            // Fall through to built-in defaults
        }

        return self::defaults();
    }

    /**
     * Force-refresh the catalog from RivoCP/registry.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function refresh(): array
    {
        try {
            Cache::forget(self::CACHE_KEY);
            $remote = self::fetchRemote();
            if (is_array($remote) && $remote !== []) {
                Cache::put(self::CACHE_KEY, $remote, now()->addHours(6));

                return array_merge(self::defaults(), $remote);
            }
        } catch (\Throwable) {
            // Fall through
        }

        return self::defaults();
    }

    /**
     * @return ?array<string, array<string, mixed>>
     */
    private static function fetchRemote(): ?array
    {
        if (app()->runningUnitTests()) {
            return null;
        }

        try {
            $resp = Http::timeout(4)->acceptJson()->get(self::REGISTRY_URL);
            if (! $resp->successful()) {
                return null;
            }
            $json = $resp->json();
            if (! is_array($json) || ! is_array($json['apps'] ?? null)) {
                return null;
            }
            $valid = [];
            foreach ($json['apps'] as $slug => $meta) {
                if (! is_string($slug) || ! preg_match('/^[a-z0-9_-]{2,32}$/', $slug) || ! is_array($meta)) {
                    continue;
                }
                if (empty($meta['name']) || empty($meta['source_type'])) {
                    continue;
                }
                $valid[$slug] = [
                    'name' => (string) $meta['name'],
                    'category' => (string) ($meta['category'] ?? 'Web App'),
                    'version' => (string) ($meta['version'] ?? 'latest'),
                    'min_php' => (string) ($meta['min_php'] ?? '8.3'),
                    'vhost_profile' => (string) ($meta['vhost_profile'] ?? 'default'),
                    'needs_db' => (bool) ($meta['needs_db'] ?? true),
                    'admin_path' => (string) ($meta['admin_path'] ?? '/'),
                    'source_type' => (string) $meta['source_type'],
                    'source_url' => (string) ($meta['source_url'] ?? ''),
                    'composer_package' => (string) ($meta['composer_package'] ?? ''),
                    'github_repo' => (string) ($meta['github_repo'] ?? ''),
                    'github_asset_pattern' => (string) ($meta['github_asset_pattern'] ?? ''),
                    'summary' => (string) ($meta['summary'] ?? ''),
                ];
            }

            return $valid !== [] ? $valid : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, array{
     *   name: string,
     *   category: string,
     *   version: string,
     *   min_php: string,
     *   vhost_profile: string,
     *   needs_db: bool,
     *   admin_path: string,
     *   source_type: string,
     *   source_url: string,
     *   composer_package: string,
     *   github_repo: string,
     *   github_asset_pattern: string,
     *   summary: string
     * }>
     */
    public static function defaults(): array
    {
        return [
            'wordpress' => [
                'name' => 'WordPress',
                'category' => 'CMS & Blog',
                'version' => 'latest',
                'min_php' => '8.3',
                'vhost_profile' => 'wordpress',
                'needs_db' => true,
                'admin_path' => '/wp-admin',
                'source_type' => 'archive',
                'source_url' => 'https://wordpress.org/latest.tar.gz',
                'composer_package' => '',
                'github_repo' => '',
                'github_asset_pattern' => '',
                'summary' => 'Weltweit führendes CMS mit automatischer MariaDB-Anlage, gehärteter wp-config.php und optimiertem WordPress-VHost.',
            ],
            'nextcloud' => [
                'name' => 'Nextcloud Hub',
                'category' => 'Cloud & Groupware',
                'version' => 'latest',
                'min_php' => '8.3',
                'vhost_profile' => 'nextcloud',
                'needs_db' => true,
                'admin_path' => '/',
                'source_type' => 'archive',
                'source_url' => 'https://download.nextcloud.com/server/releases/latest.tar.bz2',
                'composer_package' => '',
                'github_repo' => '',
                'github_asset_pattern' => '',
                'summary' => 'DSGVO-konforme Self-Hosted Cloud für Dateien, Kalender (CalDAV), Kontakte (CardDAV) und Team-Zusammenarbeit.',
            ],
            'laravel' => [
                'name' => 'Laravel Skeleton',
                'category' => 'Framework',
                'version' => '13.x',
                'min_php' => '8.4',
                'vhost_profile' => 'laravel',
                'needs_db' => true,
                'admin_path' => '/',
                'source_type' => 'composer',
                'source_url' => '',
                'composer_package' => 'laravel/laravel',
                'github_repo' => '',
                'github_asset_pattern' => '',
                'summary' => 'Frisches Laravel-Projekt mit automatisch konfiguriertem public/-DocumentRoot, .env und APP_KEY.',
            ],
            'matomo' => [
                'name' => 'Matomo Analytics',
                'category' => 'Analytics (DSGVO)',
                'version' => 'latest',
                'min_php' => '8.3',
                'vhost_profile' => 'default',
                'needs_db' => true,
                'admin_path' => '/',
                'source_type' => 'archive',
                'source_url' => 'https://builds.matomo.org/matomo-latest.tar.gz',
                'composer_package' => '',
                'github_repo' => '',
                'github_asset_pattern' => '',
                'summary' => 'Datenschutzfreundliche Web-Analyse auf dem eigenen Server ohne externe Tracker.',
            ],
            'bookstack' => [
                'name' => 'BookStack Wiki',
                'category' => 'Dokumentation',
                'version' => 'latest',
                'min_php' => '8.3',
                'vhost_profile' => 'laravel',
                'needs_db' => true,
                'admin_path' => '/login',
                'source_type' => 'github_release',
                'source_url' => '',
                'composer_package' => '',
                'github_repo' => 'BookStackApp/BookStack',
                'github_asset_pattern' => 'tarball',
                'summary' => 'Strukturiertes Team-Wiki mit Büchern, Kapiteln, Markdown/WYSIWYG-Editor und Volltextsuche.',
            ],
            'joomla' => [
                'name' => 'Joomla!',
                'category' => 'CMS & Portal',
                'version' => '5.x',
                'min_php' => '8.3',
                'vhost_profile' => 'default',
                'needs_db' => true,
                'admin_path' => '/administrator',
                'source_type' => 'github_release',
                'source_url' => '',
                'composer_package' => '',
                'github_repo' => 'joomla/joomla-cms',
                'github_asset_pattern' => 'Full_Package.tar.gz',
                'summary' => 'Flexibles Open-Source-CMS mit mehrsprachiger Inhaltsverwaltung und feiner Rechte-Steuerung.',
            ],
            'drupal' => [
                'name' => 'Drupal',
                'category' => 'Enterprise CMS',
                'version' => '11.x',
                'min_php' => '8.3',
                'vhost_profile' => 'default',
                'needs_db' => true,
                'admin_path' => '/user/login',
                'source_type' => 'composer',
                'source_url' => '',
                'composer_package' => 'drupal/recommended-project',
                'github_repo' => '',
                'github_asset_pattern' => '',
                'summary' => 'Modulares Enterprise-CMS für komplexe Content-Modelle und API-first Webanwendungen.',
            ],
            'mediawiki' => [
                'name' => 'MediaWiki',
                'category' => 'Wissensdatenbank',
                'version' => '1.43 LTS',
                'min_php' => '8.3',
                'vhost_profile' => 'default',
                'needs_db' => true,
                'admin_path' => '/',
                'source_type' => 'archive',
                'source_url' => 'https://releases.wikimedia.org/mediawiki/1.43/mediawiki-1.43.0.tar.gz',
                'composer_package' => '',
                'github_repo' => '',
                'github_asset_pattern' => '',
                'summary' => 'Bewährte Wiki-Engine für umfangreiche Dokumentationen und interne Wissensportale.',
            ],
            'typo3' => [
                'name' => 'TYPO3 CMS',
                'category' => 'Enterprise CMS',
                'version' => '13 LTS',
                'min_php' => '8.3',
                'vhost_profile' => 'laravel',
                'needs_db' => true,
                'admin_path' => '/typo3',
                'source_type' => 'composer',
                'source_url' => '',
                'composer_package' => 'typo3/cms-base-distribution',
                'github_repo' => '',
                'github_asset_pattern' => '',
                'summary' => 'Enterprise-CMS mit starker Verbreitung im DACH-Raum, Mehrsprachigkeit und feingranularem Rechtekonzept.',
            ],
            'contao' => [
                'name' => 'Contao CMS',
                'category' => 'CMS & Portal',
                'version' => '5.x LTS',
                'min_php' => '8.3',
                'vhost_profile' => 'laravel',
                'needs_db' => true,
                'admin_path' => '/contao',
                'source_type' => 'composer',
                'source_url' => '',
                'composer_package' => 'contao/managed-edition',
                'github_repo' => '',
                'github_asset_pattern' => '',
                'summary' => 'Modernes Symfony-basiertes Open-Source-CMS für barrierefreie, performante Websites.',
            ],
            'flarum' => [
                'name' => 'Flarum Forum',
                'category' => 'Community',
                'version' => 'latest',
                'min_php' => '8.3',
                'vhost_profile' => 'laravel',
                'needs_db' => true,
                'admin_path' => '/admin',
                'source_type' => 'composer',
                'source_url' => '',
                'composer_package' => 'flarum/flarum',
                'github_repo' => '',
                'github_asset_pattern' => '',
                'summary' => 'Schlankes, blitzschnelles Open-Source-Forum mit moderner SPA-Oberfläche und Extension-System.',
            ],
            'prestashop' => [
                'name' => 'PrestaShop',
                'category' => 'E-Commerce',
                'version' => '8.x',
                'min_php' => '8.3',
                'vhost_profile' => 'default',
                'needs_db' => true,
                'admin_path' => '/',
                'source_type' => 'github_release',
                'source_url' => '',
                'composer_package' => '',
                'github_repo' => 'PrestaShop/PrestaShop',
                'github_asset_pattern' => '.zip',
                'summary' => 'Vollständige Open-Source-E-Commerce-Plattform mit Multi-Shop, Zahlungsmodulen und EU-Steuerregeln.',
            ],
            'grav' => [
                'name' => 'Grav Flat-File CMS',
                'category' => 'CMS & Blog',
                'version' => 'latest',
                'min_php' => '8.3',
                'vhost_profile' => 'default',
                'needs_db' => false,
                'admin_path' => '/admin',
                'source_type' => 'github_release',
                'source_url' => '',
                'composer_package' => '',
                'github_repo' => 'getgrav/grav',
                'github_asset_pattern' => 'grav-admin-v',
                'summary' => 'Ultraschnelles Flat-File-CMS auf Markdown-Basis — komplett ohne Datenbank und minimalem RAM-Bedarf.',
            ],
            'freshrss' => [
                'name' => 'FreshRSS',
                'category' => 'Produktivität',
                'version' => 'latest',
                'min_php' => '8.3',
                'vhost_profile' => 'default',
                'needs_db' => true,
                'admin_path' => '/',
                'source_type' => 'github_release',
                'source_url' => '',
                'composer_package' => '',
                'github_repo' => 'FreshRSS/FreshRSS',
                'github_asset_pattern' => 'tarball',
                'summary' => 'Schneller, selbst gehosteter RSS-/Atom-Feed-Aggregator mit Fever- und Google-Reader-API.',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function vhostProfiles(): array
    {
        return [
            'default' => 'Standard (PHP-FPM / Statisch)',
            'wordpress' => 'WordPress (FastCGI-Cache & XML-RPC/wp-config Schutz)',
            'laravel' => 'Laravel / Filament (/public DocumentRoot)',
            'nextcloud' => 'Nextcloud (CalDAV/CardDAV .well-known & große Uploads)',
            'spa' => 'Static SPA (React / Vue / Vite History Fallback)',
            'proxy' => 'Reverse Proxy (WebSocket / Upstream App)',
        ];
    }
}
