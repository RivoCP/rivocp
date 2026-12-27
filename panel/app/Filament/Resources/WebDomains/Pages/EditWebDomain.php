<?php

namespace App\Filament\Resources\WebDomains\Pages;

use App\Filament\Resources\WebDomains\WebDomainResource;
use App\Models\RivoUser;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\FileManager\Services\FileManagerSsoService;
use RivoCP\Web\Models\WebSiteProfile;
use RuntimeException;

class EditWebDomain extends EditRecord
{
    protected static string $resource = WebDomainResource::class;

    /** @var array<string, mixed> */
    protected array $profilePayload = [];

    public function getTitle(): string | Htmlable
    {
        $domain = trim((string) ($this->record?->domain ?? ''));

        return $domain !== '' ? $domain : parent::getTitle();
    }

    public function getSubheading(): string | Htmlable | null
    {
        if (! $this->record) {
            return null;
        }

        $profile = WebDomainStatusInspector::getProfile($this->record);
        $php = WebDomainStatusInspector::resolvePhpInfo($this->record, $profile);
        $ssl = WebDomainStatusInspector::resolveSslInfo($this->record, $profile);
        $features = WebDomainStatusInspector::resolveActiveFeatures($this->record, $profile);

        $parts = [
            WebDomainStatusInspector::renderBadge($php['label'], $php['icon'], $php['tone'], $php['tooltip'])->toHtml(),
            WebDomainStatusInspector::renderBadge($ssl['label'], $ssl['icon'], $ssl['tone'], $ssl['tooltip'], $ssl['sublabel'])->toHtml(),
        ];

        foreach ($features as $f) {
            $parts[] = WebDomainStatusInspector::renderBadge($f['label'], $f['icon'], $f['tone'], $f['tooltip'])->toHtml();
        }

        return new HtmlString('<div wire:poll.15s="refreshStatusBadges" style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:6px;">' . implode('', $parts) . '</div>');
    }

    public function refreshStatusBadges(): void
    {
        if (! $this->record) {
            return;
        }

        $this->record->refresh();
        $domain = strtolower(rtrim(trim((string) ($this->record->domain ?? '')), '.'));
        if ($domain !== '') {
            $ssl = WebDomainStatusInspector::resolveSslInfo($this->record);
            if (($ssl['tone'] ?? '') !== 'emerald') {
                WebDomainStatusInspector::clearLiveTlsCache($domain);
            }
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh_status')
                ->label(RivoLang::label('Status prüfen', 'Refresh Status'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (): void {
                    if ($this->record) {
                        $this->record->refresh();
                        WebDomainStatusInspector::clearLiveTlsCache((string) $this->record->domain);
                    }
                    Notification::make()
                        ->title(RivoLang::label('Live-Status aktualisiert', 'Live status refreshed'))
                        ->success()
                        ->send();
                }),
            Action::make('visit_site')
                ->label(RivoLang::label('Website öffnen', 'Visit Site'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => 'https://' . ltrim((string) ($this->record?->domain ?? ''), '/'), shouldOpenInNewTab: true),
            Action::make('open_filemanager')
                ->label(RivoLang::label('Dateimanager', 'File Manager'))
                ->icon(Heroicon::OutlinedFolderOpen)
                ->color('info')
                ->action(function () {
                    /** @var RivoUser|null $user */
                    $user = auth()->user();
                    if (! $user || ! $this->record) {
                        return null;
                    }
                    try {
                        $sso = app(FileManagerSsoService::class)->issueForDomain($this->record, $user, request()->ip());

                        return redirect()->away($sso['launch_url']);
                    } catch (RuntimeException $e) {
                        Notification::make()
                            ->title(RivoLang::label('Dateimanager nicht konfiguriert', 'File Manager not configured'))
                            ->body($e->getMessage())
                            ->warning()
                            ->send();
                    }
                }),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Convert ISPConfig enum('n','y') columns into native booleans so Filament 5 / Alpine.js Toggles never treat 'n' as truthy
        foreach (['ssl', 'ssl_letsencrypt', 'rewrite_to_https', 'enable_spdy', 'block_bad_bots', 'basic_auth_enabled', 'fastcgi_cache', 'active'] as $ynCol) {
            if (array_key_exists($ynCol, $data)) {
                $data[$ynCol] = ($data[$ynCol] === 'y' || $data[$ynCol] === true || $data[$ynCol] === 1);
            }
        }

        $profile = Schema::hasTable('rivo_web_site_profiles')
            ? WebSiteProfile::query()->where('web_domain_id', (int) $this->record->domain_id)->first()
            : null;

        $mode = (string) ($profile?->web_stack ?: 'nginx_apache_proxy');
        $data['profile_stack_mode'] = in_array($mode, ['nginx_apache_proxy', 'app_proxy'], true) ? $mode : 'nginx_apache_proxy';

        $redirType = strtolower(trim((string) ($data['redirect_type'] ?? '')));
        $redirPath = trim((string) ($data['redirect_path'] ?? ''));
        if (($data['type'] ?? 'vhost') === 'vhost') {
            if ($redirType === 'proxy') {
                $data['type'] = 'proxy';
                $data['proxy_target_url'] = $redirPath;
            } elseif (in_array($redirType, ['r=301', 'r'], true) && $redirPath !== '') {
                $data['type'] = 'redirect';
                $data['quick_redirect_target'] = $redirPath;
                $data['quick_redirect_code'] = $redirType === 'r' ? 'R' : 'R=301';
            }
        }
        $data['profile_backend_port'] = $profile?->apache_backend_port && (int) $profile->apache_backend_port !== 8088
            ? (int) $profile->apache_backend_port
            : null;
        $data['profile_http3_quic'] = $profile !== null
            ? (($profile->http3_quic_enabled ?? 'n') === 'y')
            : \App\Support\WebServerDetector::isHttp3Supported();
        $data['profile_brotli'] = ($profile?->brotli_enabled ?? 'y') === 'y';
        $data['profile_static_cache'] = ($profile?->static_cache_enabled ?? 'n') === 'y';
        $data['profile_hsts'] = ($profile?->hsts_enabled ?? 'y') === 'y';
        $data['profile_security_headers'] = ($profile?->security_headers_enabled ?? 'y') === 'y';
        $data['profile_modsecurity'] = ($profile?->modsecurity_enabled ?? 'n') === 'y';
        $data['profile_websocket'] = ($profile?->websocket_enabled ?? 'n') === 'y';
        $data['profile_force_http11'] = ($profile?->force_http1 ?? 'n') === 'y';

        if (trim((string) ($data['php_open_basedir'] ?? '')) === '' && $this->record) {
            $dr = rtrim((string) ($this->record->document_root ?: "/var/www/clients/client0/web{$this->record->domain_id}"), '/');
            $dom = strtolower(trim((string) ($this->record->domain ?? '')));
            if ($dom !== '') {
                $data['php_open_basedir'] = "{$dr}/web:{$dr}/private:{$dr}/tmp:/var/www/{$dom}/web:/usr/share/php:/tmp:/dev/random:/dev/urandom";
            }
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach (['ssl', 'ssl_letsencrypt', 'rewrite_to_https', 'enable_spdy', 'block_bad_bots', 'basic_auth_enabled', 'fastcgi_cache', 'active'] as $ynCol) {
            if (array_key_exists($ynCol, $data)) {
                $data[$ynCol] = ($data[$ynCol] === true || $data[$ynCol] === 'y' || $data[$ynCol] === 1 || $data[$ynCol] === '1') ? 'y' : 'n';
            }
        }

        $webStack = (string) ($data['profile_stack_mode'] ?? 'nginx_apache_proxy');
        $backendPort = ! empty($data['profile_backend_port']) ? (int) $data['profile_backend_port'] : 8088;

        $selectedType = (string) ($data['type'] ?? 'vhost');
        if ($selectedType === 'proxy') {
            $target = trim((string) ($data['proxy_target_url'] ?? ''));
            if ($target !== '' && ! preg_match('#^https?://#i', $target)) {
                $target = 'http://' . ltrim($target, '/');
            }
            $data['type'] = 'vhost';
            $data['php'] = 'no';
            $data['redirect_type'] = 'proxy';
            $data['redirect_path'] = rtrim($target, '/');
            $webStack = 'app_proxy';
            $data['profile_websocket'] = true;
        } elseif ($selectedType === 'redirect') {
            $target = trim((string) ($data['quick_redirect_target'] ?? ''));
            if ($target !== '' && ! preg_match('#^https?://#i', $target)) {
                $target = 'https://' . ltrim($target, '/');
            }
            $code = in_array((string) ($data['quick_redirect_code'] ?? 'R=301'), ['R=301', 'R'], true)
                ? (string) $data['quick_redirect_code']
                : 'R=301';
            $data['type'] = 'vhost';
            $data['php'] = 'no';
            $data['redirect_type'] = $code;
            $data['redirect_path'] = rtrim($target, '/');
        } elseif ($selectedType === 'vhost' && in_array(strtolower(trim((string) ($data['redirect_type'] ?? ''))), ['proxy', 'r=301', 'r'], true)) {
            $data['redirect_type'] = '';
            $data['redirect_path'] = '';
        }

        $this->profilePayload = [
            'web_stack' => in_array($webStack, ['nginx_apache_proxy', 'app_proxy'], true) ? $webStack : 'nginx_apache_proxy',
            'apache_backend_port' => $webStack === 'app_proxy' ? $backendPort : 8088,
            'http3_quic_enabled' => ! empty($data['profile_http3_quic']) ? 'y' : 'n',
            'brotli_enabled' => ! empty($data['profile_brotli']) ? 'y' : 'n',
            'static_cache_enabled' => ! empty($data['profile_static_cache']) ? 'y' : 'n',
            'hsts_enabled' => ! empty($data['profile_hsts']) ? 'y' : 'n',
            'security_headers_enabled' => ! empty($data['profile_security_headers']) ? 'y' : 'n',
            'modsecurity_enabled' => ! empty($data['profile_modsecurity']) ? 'y' : 'n',
            'websocket_enabled' => ! empty($data['profile_websocket']) ? 'y' : 'n',
            'force_http1' => ! empty($data['profile_force_http11']) ? 'y' : 'n',
        ];

        // Sync live NGINX reverse proxy block into web_domain.nginx_directives so nginx_plugin writes it directly to disk
        $existingNginx = (string) ($data['nginx_directives'] ?? '');
        $cleaned = trim((string) preg_replace(
            '/# BEGIN RIVOCP APP PROXY.*?# END RIVOCP APP PROXY\s*/s',
            '',
            $existingNginx
        ));

        if ($this->profilePayload['web_stack'] === 'app_proxy' && $backendPort >= 1 && $backendPort <= 65535) {
            $proxyBlock = implode("\n", [
                '# BEGIN RIVOCP APP PROXY',
                'location / {',
                "    proxy_pass http://127.0.0.1:{$backendPort};",
                '    proxy_http_version 1.1;',
                '    proxy_set_header Upgrade $http_upgrade;',
                '    proxy_set_header Connection "upgrade";',
                '    proxy_set_header Host $host;',
                '    proxy_set_header X-Real-IP $remote_addr;',
                '    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;',
                '    proxy_set_header X-Forwarded-Proto $scheme;',
                '}',
                '# END RIVOCP APP PROXY',
            ]);
            $data['nginx_directives'] = $cleaned !== '' ? ($cleaned . "\n\n" . $proxyBlock) : $proxyBlock;
        } else {
            $data['nginx_directives'] = $cleaned;
        }

        unset(
            $data['proxy_target_url'],
            $data['quick_redirect_target'],
            $data['quick_redirect_code'],
            $data['profile_stack_mode'],
            $data['profile_backend_port'],
            $data['profile_http3_quic'],
            $data['profile_brotli'],
            $data['profile_static_cache'],
            $data['profile_hsts'],
            $data['profile_security_headers'],
            $data['profile_modsecurity'],
            $data['profile_websocket'],
            $data['profile_force_http11'],
        );

        return $data;
    }

    protected function afterSave(): void
    {
        if (! Schema::hasTable('rivo_web_site_profiles') || $this->profilePayload === []) {
            return;
        }

        WebSiteProfile::query()->updateOrCreate(
            ['web_domain_id' => (int) $this->record->domain_id],
            array_merge($this->profilePayload, [
                'server_id' => (int) ($this->record->server_id ?: 1),
            ])
        );

        WebDomainStatusInspector::clearLiveTlsCache((string) $this->record->domain);
    }
}
