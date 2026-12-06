<?php

namespace App\Filament\Resources\WebDomains\Pages;

use App\Filament\Resources\WebDomains\WebDomainResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Schema;
use RivoCP\Web\Models\WebSiteProfile;

class EditWebDomain extends EditRecord
{
    protected static string $resource = WebDomainResource::class;

    /** @var array<string, mixed> */
    protected array $profilePayload = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $profile = Schema::hasTable('rivo_web_site_profiles')
            ? WebSiteProfile::query()->where('web_domain_id', (int) $this->record->domain_id)->first()
            : null;

        $mode = (string) ($profile?->web_stack ?: 'nginx_apache_proxy');
        $data['profile_stack_mode'] = in_array($mode, ['nginx_apache_proxy', 'app_proxy'], true) ? $mode : 'nginx_apache_proxy';
        $data['profile_backend_port'] = $profile?->apache_backend_port && (int) $profile->apache_backend_port !== 8088
            ? (int) $profile->apache_backend_port
            : null;
        $data['profile_http3_quic'] = ($profile?->http3_quic_enabled ?? 'n') === 'y';
        $data['profile_static_cache'] = ($profile?->static_cache_enabled ?? 'n') === 'y';
        $data['profile_modsecurity'] = ($profile?->modsecurity_enabled ?? 'n') === 'y';
        $data['profile_force_http11'] = ($profile?->force_http1 ?? 'n') === 'y';

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $webStack = (string) ($data['profile_stack_mode'] ?? 'nginx_apache_proxy');
        $backendPort = ! empty($data['profile_backend_port']) ? (int) $data['profile_backend_port'] : 8088;

        $this->profilePayload = [
            'web_stack' => in_array($webStack, ['nginx_apache_proxy', 'app_proxy'], true) ? $webStack : 'nginx_apache_proxy',
            'apache_backend_port' => $webStack === 'app_proxy' ? $backendPort : 8088,
            'http3_quic_enabled' => ! empty($data['profile_http3_quic']) ? 'y' : 'n',
            'static_cache_enabled' => ! empty($data['profile_static_cache']) ? 'y' : 'n',
            'modsecurity_enabled' => ! empty($data['profile_modsecurity']) ? 'y' : 'n',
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
            $data['profile_stack_mode'],
            $data['profile_backend_port'],
            $data['profile_http3_quic'],
            $data['profile_static_cache'],
            $data['profile_modsecurity'],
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
    }
}
