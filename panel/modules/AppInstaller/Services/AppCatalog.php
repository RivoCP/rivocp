<?php

namespace RivoCP\AppInstaller\Services;

class AppCatalog
{
    /**
     * Curated catalog of 1-click web applications with recommended PHP version & VHost profile.
     *
     * @return array<string, array{name: string, category: string, version: string, min_php: string, vhost_profile: string, needs_db: bool, admin_path: string, summary: string}>
     */
    public static function all(): array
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
                'summary' => 'Modulares Enterprise-CMS für komplexe Content-Modelle und API-first Webanwendungen.',
            ],
            'mediawiki' => [
                'name' => 'MediaWiki',
                'category' => 'Wissensdatenbank',
                'version' => '1.43',
                'min_php' => '8.3',
                'vhost_profile' => 'default',
                'needs_db' => true,
                'admin_path' => '/',
                'summary' => 'Bewährte Wiki-Engine für umfangreiche Dokumentationen und interne Wissensportale.',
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
