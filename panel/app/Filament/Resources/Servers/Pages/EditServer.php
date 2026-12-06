<?php

namespace App\Filament\Resources\Servers\Pages;

use App\Filament\Resources\Servers\ServerResource;
use App\Support\RivoLang;
use App\Support\ServerConfigIni;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Schema;
use RivoCP\CrowdSec\Models\CrowdSecNode;
use RivoCP\Dns\Models\DnsProvider;

class EditServer extends EditRecord
{
    protected static string $resource = ServerResource::class;

    public string $originalRawConfig = '';

    public function getTitle(): string|Htmlable
    {
        $name = (string) ($this->record?->server_name ?? 'Server');

        return RivoLang::label("Server konfigurieren: {$name}", "Configure Server: {$name}");
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $raw = (string) ($data['config'] ?? '');
        $this->originalRawConfig = $raw;
        $data['ini'] = ServerConfigIni::toFormState($raw);
        $data['cf'] = $this->loadCloudflareState();
        $data['crowdsec'] = $this->loadCrowdSecState((int) ($this->record?->server_id ?? 1));

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $raw = (string) ($data['config'] ?? '');
        $ini = is_array($data['ini'] ?? null) ? $data['ini'] : [];
        $cf = is_array($data['cf'] ?? null) ? $data['cf'] : [];
        $crowdsec = is_array($data['crowdsec'] ?? null) ? $data['crowdsec'] : [];

        // If the admin directly edited the raw INI textarea, keep their raw edits;
        // otherwise losslessly merge the structured tab fields into the original INI.
        if (trim($raw) === trim($this->originalRawConfig)) {
            $data['config'] = ServerConfigIni::merge($this->originalRawConfig, $ini);
        }

        $this->persistCloudflareState($cf);
        $this->persistCrowdSecState((int) ($this->record?->server_id ?? 1), (string) ($data['server_name'] ?? 'node'), $crowdsec);

        unset($data['ini'], $data['cf'], $data['crowdsec']);

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadCloudflareState(): array
    {
        try {
            if (! Schema::hasTable('rivo_dns_providers')) {
                return ['active' => false, 'default_proxied' => false, 'name' => 'Cloudflare', 'account_id' => '', 'api_token' => ''];
            }

            $provider = DnsProvider::withoutGlobalScopes()
                ->where('driver', 'cloudflare')
                ->orderByDesc('active')
                ->orderBy('id')
                ->first();

            if (! $provider) {
                return ['active' => false, 'default_proxied' => false, 'name' => 'Cloudflare', 'account_id' => '', 'api_token' => ''];
            }

            return [
                'active' => $provider->active === 'y',
                'default_proxied' => ($provider->default_proxied ?? 'n') === 'y',
                'name' => (string) ($provider->name ?: 'Cloudflare'),
                'account_id' => (string) ($provider->account_id ?? ''),
                'api_token' => '',
            ];
        } catch (\Throwable) {
            return ['active' => false, 'default_proxied' => false, 'name' => 'Cloudflare', 'account_id' => '', 'api_token' => ''];
        }
    }

    /**
     * @param  array<string, mixed>  $cf
     */
    private function persistCloudflareState(array $cf): void
    {
        try {
            if (empty($cf) || ! Schema::hasTable('rivo_dns_providers')) {
                return;
            }

            $provider = DnsProvider::withoutGlobalScopes()
                ->where('driver', 'cloudflare')
                ->orderByDesc('active')
                ->orderBy('id')
                ->first();

            $token = trim((string) ($cf['api_token'] ?? ''));
            $isActive = (bool) ($cf['active'] ?? false);

            // Do not create an empty provider record if Cloudflare is disabled and no token was entered
            if (! $provider && ! $isActive && $token === '') {
                return;
            }

            if (! $provider) {
                $provider = new DnsProvider([
                    'driver' => 'cloudflare',
                    'sys_userid' => (int) (auth()->id() ?? 1),
                    'sys_groupid' => 1,
                ]);
            }

            $provider->name = trim((string) ($cf['name'] ?? '')) ?: 'Cloudflare';
            $provider->active = $isActive ? 'y' : 'n';

            if (Schema::hasColumn('rivo_dns_providers', 'account_id')) {
                $provider->account_id = trim((string) ($cf['account_id'] ?? ''));
            }
            if (Schema::hasColumn('rivo_dns_providers', 'default_proxied')) {
                $provider->default_proxied = ! empty($cf['default_proxied']) ? 'y' : 'n';
            }
            if ($token !== '') {
                $provider->setPlainToken($token);
            }

            $provider->save();
        } catch (\Throwable) {
            // Non-fatal if provider table schema differs
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function loadCrowdSecState(int $serverId): array
    {
        $defaults = [
            'active' => false,
            'role' => 'standalone',
            'bouncer_type' => 'nftables',
            'lapi_url' => 'http://127.0.0.1:8085',
            'bouncer_api_key' => '',
            'collections' => [
                'crowdsecurity/linux',
                'crowdsecurity/sshd',
                'crowdsecurity/nginx',
                'crowdsecurity/postfix',
                'crowdsecurity/dovecot',
            ],
        ];

        try {
            if (! Schema::hasTable('rivo_crowdsec_nodes')) {
                return $defaults;
            }

            $node = CrowdSecNode::query()->where('server_id', $serverId)->first();
            if (! $node) {
                return $defaults;
            }

            return [
                'active' => $node->active === 'y',
                'role' => (string) ($node->role ?: 'standalone'),
                'bouncer_type' => (string) ($node->bouncer_type ?: 'nftables'),
                'lapi_url' => (string) ($node->lapi_url ?: 'http://127.0.0.1:8085'),
                'bouncer_api_key' => '',
                'collections' => $node->collectionList(),
            ];
        } catch (\Throwable) {
            return $defaults;
        }
    }

    /**
     * @param  array<string, mixed>  $cs
     */
    private function persistCrowdSecState(int $serverId, string $serverName, array $cs): void
    {
        try {
            if (empty($cs) || ! Schema::hasTable('rivo_crowdsec_nodes')) {
                return;
            }

            $node = CrowdSecNode::query()->where('server_id', $serverId)->first();
            $isActive = (bool) ($cs['active'] ?? false);
            $apiKey = trim((string) ($cs['bouncer_api_key'] ?? ''));

            if (! $node && ! $isActive && $apiKey === '') {
                return;
            }

            if (! $node) {
                $node = new CrowdSecNode([
                    'server_id' => $serverId,
                    'name' => $serverName ?: "node-{$serverId}",
                    'last_status' => 'configured',
                ]);
            }

            $node->active = $isActive ? 'y' : 'n';
            $node->role = (string) ($cs['role'] ?: 'standalone');
            $node->bouncer_type = (string) ($cs['bouncer_type'] ?: 'nftables');
            $node->lapi_url = rtrim((string) ($cs['lapi_url'] ?: 'http://127.0.0.1:8085'), '/');
            $rawCollections = $cs['collections'] ?? [];
            $node->collections = is_array($rawCollections)
                ? implode(', ', array_values(array_unique(array_filter(array_map('trim', $rawCollections)))))
                : trim((string) $rawCollections);
            if ($apiKey !== '') {
                $node->setPlainApiKey($apiKey);
            }
            if ($isActive && empty($node->last_status)) {
                $node->last_status = 'active';
            }

            $node->save();
        } catch (\Throwable) {
            // Non-fatal if CrowdSec table schema differs
        }
    }
}
