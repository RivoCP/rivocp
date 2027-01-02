<?php

namespace RivoCP\Mail\Filament\Pages;

use App\Services\DatalogService;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;
use UnitEnum;

class ManageWebmailPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static ?int $navigationSort = 45;

    protected static ?string $slug = 'mail-webmail';

    protected string $view = 'filament.pages.manage-webmail';

    public string $activeTab = 'snappymail';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return RivoLang::group('sites');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Webmail & Groupware', 'Webmail & Groupware');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Webmail-Switch & Plugin-Installer', 'Webmail Switch & Plugin Installer');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $active = $this->detectActiveWebmail();
        if (in_array($active, ['snappymail', 'roundcube', 'sogo'], true)) {
            $this->activeTab = $active;
        }
    }

    public function detectActiveWebmail(): string
    {
        $marker = '/etc/rivocpd/webmail.active';
        if (is_readable($marker)) {
            $val = strtolower(trim((string) @file_get_contents($marker)));
            if (in_array($val, ['snappymail', 'roundcube', 'sogo'], true)) {
                return $val;
            }
        }
        if (is_dir('/var/lib/snappymail')) {
            return 'snappymail';
        }
        if (is_dir('/usr/share/roundcube') || is_dir('/var/lib/roundcube')) {
            return 'roundcube';
        }
        if (is_executable('/usr/sbin/sogod')) {
            return 'sogo';
        }

        return 'none';
    }

    /**
     * @return array<string, array{id: string, name: string, tagline: string, ram: string, installed: bool, version: ?string, active: bool}>
     */
    public function getClients(): array
    {
        $active = $this->detectActiveWebmail();

        // SnappyMail version
        $snappyInstalled = is_dir('/var/lib/snappymail');
        $snappyVer = null;
        if ($snappyInstalled) {
            foreach (['/var/lib/snappymail/data/VERSION', '/var/lib/snappymail/snappymail/v/VERSION'] as $vf) {
                if (is_readable($vf)) {
                    $snappyVer = trim((string) @file_get_contents($vf));
                    break;
                }
            }
            if (! $snappyVer && is_dir('/var/lib/snappymail/snappymail/v')) {
                $dirs = array_values(array_filter(scandir('/var/lib/snappymail/snappymail/v') ?: [], fn ($d) => preg_match('/^\d+\.\d+/', $d)));
                rsort($dirs);
                $snappyVer = $dirs[0] ?? '2.38.0';
            }
            $snappyVer ??= '2.38.0';
        }

        // Roundcube version
        $rcRoot = is_dir('/usr/share/roundcube') ? '/usr/share/roundcube' : (is_dir('/var/lib/roundcube') ? '/var/lib/roundcube' : null);
        $rcVer = null;
        if ($rcRoot !== null) {
            $ini = $rcRoot . '/program/include/iniset.php';
            if (is_readable($ini) && preg_match("/RCMAIL_VERSION',\s*'([^']+)'/", (string) @file_get_contents($ini), $m)) {
                $rcVer = $m[1];
            }
            $rcVer ??= '1.6.0';
        }

        // SOGo version (safe even when shell_exec is disabled in PHP-FPM disable_functions)
        $sogoInstalled = is_executable('/usr/sbin/sogod');
        $sogoVer = null;
        if ($sogoInstalled) {
            if (is_readable('/var/lib/dpkg/status')) {
                $status = (string) @file_get_contents('/var/lib/dpkg/status');
                if (preg_match('/^Package:\s*sogo\b.*?^Version:\s*([^\r\n]+)/ms', $status, $m) && preg_match('/(\d+\.\d+\.\d+)/', $m[1], $vm)) {
                    $sogoVer = $vm[1];
                }
            }
            if ($sogoVer === null && function_exists('shell_exec')) {
                $out = \rivo_shell_exec("dpkg-query -W -f='\${Version}' sogo 2>/dev/null");
                if (is_string($out) && preg_match('/(\d+\.\d+\.\d+)/', $out, $m)) {
                    $sogoVer = $m[1];
                }
            }
            $sogoVer ??= '5.11.0';
        }

        return [
            'snappymail' => [
                'id' => 'snappymail',
                'name' => 'SnappyMail',
                'tagline' => 'Ultra-leichtgewichtiges, modernes PHP-Webmail (Standard, 0 MB Dauer-RAM, PGP & Sieve)',
                'ram' => '~0 MB Idle (PHP-FPM)',
                'installed' => $snappyInstalled,
                'version' => $snappyVer,
                'active' => $active === 'snappymail',
            ],
            'roundcube' => [
                'id' => 'roundcube',
                'name' => 'Roundcube',
                'tagline' => 'Klassisches Open-Source-PHP-Webmail mit riesigem Plugin-Ökosystem (Composer & Core-Plugins)',
                'ram' => '~0 MB Idle (PHP-FPM)',
                'installed' => $rcRoot !== null,
                'version' => $rcVer,
                'active' => $active === 'roundcube',
            ],
            'sogo' => [
                'id' => 'sogo',
                'name' => 'SOGo Groupware',
                'tagline' => 'Vollständige Groupware: Webmail + CalDAV/CardDAV-Kalender & Exchange ActiveSync',
                'ram' => '~350–500 MB (sogod + memcached)',
                'installed' => $sogoInstalled,
                'version' => $sogoVer,
                'active' => $active === 'sogo',
            ],
        ];
    }

    /**
     * Curated addon/plugin catalog per webmail client with strict min/max version constraints.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAddonsForClient(string $client, ?string $installedVersion): array
    {
        $catalog = match ($client) {
            'roundcube' => [
                ['slug' => 'managesieve', 'package' => 'core:managesieve', 'name' => 'ManageSieve (Filter & Abwesenheit)', 'desc' => 'Visuelle Mailfilter & Auto-Responder direkt über Dovecot Sieve.', 'min' => '1.4.0', 'max' => '1.9.99', 'type' => 'Core'],
                ['slug' => 'password', 'package' => 'core:password', 'name' => 'Passwort-Änderung', 'desc' => 'Erlaubt Nutzern das sichere Ändern des Postfach-Passworts im Webmail.', 'min' => '1.4.0', 'max' => '1.9.99', 'type' => 'Core'],
                ['slug' => 'markasjunk', 'package' => 'core:markasjunk', 'name' => 'Spam/Ham-Training (Rspamd)', 'desc' => 'Meldet markierte E-Mails direkt an Rspamd (learn_spam / learn_ham).', 'min' => '1.4.0', 'max' => '1.9.99', 'type' => 'Core'],
                ['slug' => 'enigma', 'package' => 'core:enigma', 'name' => 'Enigma PGP', 'desc' => 'OpenPGP-Verschlüsselung & Signierung direkt im Webmail.', 'min' => '1.4.0', 'max' => '1.9.99', 'type' => 'Core'],
                ['slug' => 'zipdownload', 'package' => 'core:zipdownload', 'name' => 'ZIP-Download', 'desc' => 'Mehrere Anhänge oder ganze Ordner als ZIP herunterladen.', 'min' => '1.4.0', 'max' => '1.9.99', 'type' => 'Core'],
                ['slug' => 'carddav', 'package' => 'roundcube/carddav', 'name' => 'CardDAV Adressbuch', 'desc' => 'Synchronisiert Kontakte mit Nextcloud, iOS, Android & macOS.', 'min' => '1.5.0', 'max' => '1.7.99', 'type' => 'Composer'],
                ['slug' => 'calendar', 'package' => 'kolab/calendar', 'name' => 'Kalender & CalDAV', 'desc' => 'Vollständige Kalender-Integration inkl. Einladungen & CalDAV.', 'min' => '1.5.0', 'max' => '1.7.99', 'type' => 'Composer'],
                ['slug' => 'twofactor_gauthenticator', 'package' => 'alexandregz/twofactor_gauthenticator', 'name' => '2FA / TOTP Authenticator', 'desc' => 'Zwei-Faktor-Authentifizierung per TOTP-App für Roundcube-Logins.', 'min' => '1.4.0', 'max' => '1.7.99', 'type' => 'Composer'],
                ['slug' => 'contextmenu', 'package' => 'johndoh/contextmenu', 'name' => 'Kontextmenü (Rechtsklick)', 'desc' => 'Desktop-ähnliches Rechtsklick-Menü für E-Mails und Ordner.', 'min' => '1.4.0', 'max' => '1.7.99', 'type' => 'Composer'],
            ],
            'snappymail' => [
                ['slug' => 'change-password-poppassd', 'package' => 'snappymail:change-password-poppassd', 'name' => 'Passwort ändern (Dovecot/SQL)', 'desc' => 'Ermöglicht Postfach-Nutzern den Passwortwechsel direkt in SnappyMail.', 'min' => '2.25.0', 'max' => '3.99.99', 'type' => 'Plugin'],
                ['slug' => 'two-factor-auth', 'package' => 'snappymail:two-factor-auth', 'name' => '2FA / TOTP Login-Schutz', 'desc' => 'Aktiviert TOTP-Zwei-Faktor-Authentifizierung pro Webmail-Konto.', 'min' => '2.28.0', 'max' => '3.99.99', 'type' => 'Plugin'],
                ['slug' => 'override-smtp-credentials', 'package' => 'snappymail:override-smtp-credentials', 'name' => 'SMTP-Relay Override', 'desc' => 'Optionale SMTP-Credentials pro Domain für ausgehende Mails.', 'min' => '2.25.0', 'max' => '3.99.99', 'type' => 'Plugin'],
                ['slug' => 'add-x-originating-ip', 'package' => 'snappymail:add-x-originating-ip', 'name' => 'X-Originating-IP Header', 'desc' => 'Optionaler Audit-Header für interne Unternehmens-Mailserver.', 'min' => '2.20.0', 'max' => '3.99.99', 'type' => 'Plugin'],
            ],
            'sogo' => [
                ['slug' => 'sogo-activesync', 'package' => 'apt:sogo-activesync', 'name' => 'Exchange ActiveSync (EAS)', 'desc' => 'Push-Mail, Kalender & Kontakte nativ für iOS, Android & Outlook.', 'min' => '5.0.0', 'max' => '5.99.99', 'type' => 'APT-Modul'],
                ['slug' => 'sogo-sieve', 'package' => 'sogo:sieve', 'name' => 'Dovecot ManageSieve', 'desc' => 'Verbindet SOGo-Filterregeln & Abwesenheitsnotizen mit Dovecot.', 'min' => '5.0.0', 'max' => '5.99.99', 'type' => 'Modul'],
                ['slug' => 'sogo-autodiscover', 'package' => 'sogo:wellknown', 'name' => 'CalDAV / CardDAV Well-Known', 'desc' => 'Richtet /.well-known/caldav & /.well-known/carddav im Webserver ein.', 'min' => '5.0.0', 'max' => '5.99.99', 'type' => 'Webserver'],
            ],
            default => [],
        };

        $detectedPlugins = $this->detectInstalledAddons($client);

        return array_map(function (array $item) use ($installedVersion, $detectedPlugins): array {
            $compatible = true;
            $compatNote = "Erfordert v{$item['min']} – {$item['max']}";
            if ($installedVersion !== null) {
                $cleanVer = preg_replace('/[^0-9.]/', '', $installedVersion) ?: '0.0.0';
                $compatible = version_compare($cleanVer, $item['min'], '>=') && version_compare($cleanVer, $item['max'], '<=');
                $compatNote = $compatible
                    ? "Kompatibel mit v{$installedVersion}"
                    : "Inkompatibel mit v{$installedVersion} (benötigt {$item['min']} – {$item['max']})";
            }

            return array_merge($item, [
                'installed' => in_array($item['slug'], $detectedPlugins, true),
                'compatible' => $compatible,
                'compat_note' => $compatNote,
            ]);
        }, $catalog);
    }

    /**
     * @return array<int, string>
     */
    private function detectInstalledAddons(string $client): array
    {
        if ($client === 'roundcube') {
            $cfg = '/etc/roundcube/config.inc.php';
            if (is_readable($cfg) && preg_match("/plugins'\]\s*=\s*\[([^\]]*)\]/", (string) @file_get_contents($cfg), $m)) {
                preg_match_all("/'([^']+)'/", $m[1], $pm);

                return $pm[1] ?? [];
            }

            return [];
        }
        if ($client === 'snappymail') {
            foreach (['/var/lib/snappymail/data/_data_/_default_/plugins', '/var/lib/snappymail/_data_/_default_/plugins'] as $dir) {
                if (is_dir($dir)) {
                    return array_values(array_filter(scandir($dir) ?: [], fn ($d) => $d !== '.' && $d !== '..' && is_dir($dir . '/' . $d)));
                }
            }

            return [];
        }
        if ($client === 'sogo') {
            $out = [];
            if (file_exists('/usr/lib/GNUstep/SOGo/ActiveSync.SOGo') || file_exists('/usr/lib64/GNUstep/SOGo/ActiveSync.SOGo')) {
                $out[] = 'sogo-activesync';
            }
            if (is_readable('/etc/sogo/sogo.conf') && str_contains((string) @file_get_contents('/etc/sogo/sogo.conf'), 'SOGoSieveServer')) {
                $out[] = 'sogo-sieve';
            }

            return $out;
        }

        return [];
    }

    public function switchWebmail(string $client): void
    {
        abort_unless(self::canAccess(), 403);
        if (! in_array($client, ['snappymail', 'roundcube', 'sogo'], true)) {
            return;
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_server_operations',
                action: 'i',
                primaryField: 'id',
                primaryId: 1,
                oldRecord: [],
                newRecord: [
                    'operation' => 'webmail_switch',
                    'client' => $client,
                ],
                serverId: 1,
            );
        }

        $this->activeTab = $client;
        Notification::make()
            ->title("Webmail-Wechsel auf {$client} gestartet")
            ->body('rivocpd installiert fehlende Pakete, schaltet /webmail im Webserver um und lädt den Dienst neu.')
            ->success()
            ->send();
    }

    public function manageAddon(string $client, string $slug, string $action): void
    {
        abort_unless(self::canAccess(), 403);
        if (! in_array($client, ['snappymail', 'roundcube', 'sogo'], true) || ! in_array($action, ['install', 'remove'], true)) {
            return;
        }

        $clients = $this->getClients();
        $meta = $clients[$client] ?? null;
        if (! $meta || ! $meta['installed']) {
            Notification::make()->title("{$client} ist noch nicht installiert")->body('Bitte zuerst oben auf dieses Webmail umschalten / installieren.')->warning()->send();

            return;
        }

        $addons = $this->getAddonsForClient($client, $meta['version']);
        $target = collect($addons)->firstWhere('slug', $slug);
        if (! $target) {
            return;
        }
        if ($action === 'install' && ! $target['compatible']) {
            Notification::make()
                ->title('Versionsprüfung fehlgeschlagen')
                ->body($target['compat_note'])
                ->danger()
                ->send();

            return;
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_server_operations',
                action: 'i',
                primaryField: 'id',
                primaryId: 1,
                oldRecord: [],
                newRecord: [
                    'operation' => 'webmail_addon',
                    'client' => $client,
                    'slug' => $slug,
                    'package' => $target['package'],
                    'action' => $action,
                ],
                serverId: 1,
            );
        }

        Notification::make()
            ->title($action === 'install' ? "Addon „{$target['name']}“ wird installiert" : "Addon „{$target['name']}“ wird entfernt")
            ->body("Ziel: {$client} (v{$meta['version']}) · Paket: {$target['package']}")
            ->success()
            ->send();
    }
}
