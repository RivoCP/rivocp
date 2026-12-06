<?php

namespace App\Filament\Resources\Servers\Pages;

use App\Filament\Resources\Servers\ServerResource;
use App\Support\RivoLang;
use App\Support\ServerConfigIni;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Schema;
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

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $raw = (string) ($data['config'] ?? '');
        $ini = is_array($data['ini'] ?? null) ? $data['ini'] : [];
        $cf = is_array($data['cf'] ?? null) ? $data['cf'] : [];

        // If the admin directly edited the raw INI textarea, keep their raw edits;
        // otherwise losslessly merge the structured tab fields into the original INI.
        if (trim($raw) === trim($this->originalRawConfig)) {
            $data['config'] = ServerConfigIni::merge($this->originalRawConfig, $ini);
        }

        $this->persistCloudflareState($cf);

        unset($data['ini'], $data['cf']);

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
}
