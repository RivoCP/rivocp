<?php

namespace App\Filament\Resources\WebDomains\Pages;

use App\Filament\Resources\WebDomains\WebDomainResource;
use App\Models\MailDomain;
use App\Support\DnsModeResolver;
use App\Support\RivoLang;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RivoCP\Database\Models\DatabaseInstance;
use RivoCP\Dns\Drivers\CloudflareDnsDriver;
use RivoCP\Dns\Models\DnsProvider;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;

class CreateWebDomain extends CreateRecord
{
    protected static string $resource = WebDomainResource::class;

    protected bool $shouldCreateMailDomain = false;

    protected bool $shouldCreateDatabase = false;

    protected ?int $mailServerId = null;

    protected bool $isProxyType = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->shouldCreateMailDomain = (bool) ($data['create_mail_domain'] ?? false);
        $this->shouldCreateDatabase = (bool) ($data['create_database'] ?? false);
        $this->mailServerId = isset($data['mail_server_id']) && $data['mail_server_id'] !== ''
            ? (int) $data['mail_server_id']
            : null;
        $this->isProxyType = false;

        $selectedType = (string) ($data['type'] ?? 'vhost');
        if ($selectedType === 'proxy') {
            $this->isProxyType = true;
            $target = trim((string) ($data['proxy_target_url'] ?? ''));
            if ($target !== '' && ! preg_match('#^https?://#i', $target)) {
                $target = 'http://' . ltrim($target, '/');
            }
            $data['type'] = 'vhost';
            $data['php'] = 'no';
            $data['redirect_type'] = 'proxy';
            $data['redirect_path'] = rtrim($target, '/');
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
        }

        if (! empty($data['enable_auto_ssl'])) {
            $data['ssl'] = 'y';
            $data['ssl_letsencrypt'] = 'y';
            $data['rewrite_to_https'] = 'y';
        }

        unset(
            $data['proxy_target_url'],
            $data['quick_redirect_target'],
            $data['quick_redirect_code'],
            $data['create_mail_domain'],
            $data['create_database'],
            $data['enable_auto_ssl'],
            $data['mail_server_id'],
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

    protected function afterCreate(): void
    {
        $domain = strtolower(trim((string) ($this->record->domain ?? '')));
        if ($domain === '') {
            return;
        }

        // Pre-populate standard document_root, system_user/group & php_open_basedir if empty
        $dirty = false;
        if (empty($this->record->document_root)) {
            $this->record->document_root = "/var/www/clients/client0/web{$this->record->domain_id}";
            $dirty = true;
        }
        if (empty($this->record->system_user)) {
            $this->record->system_user = "web{$this->record->domain_id}";
            $dirty = true;
        }
        if (empty($this->record->system_group)) {
            $this->record->system_group = 'client0';
            $dirty = true;
        }
        if (Schema::hasColumn('web_domain', 'php_open_basedir') && trim((string) ($this->record->php_open_basedir ?? '')) === '') {
            $dr = (string) $this->record->document_root;
            $this->record->php_open_basedir = "{$dr}/web:{$dr}/private:{$dr}/tmp:/var/www/{$domain}/web:/usr/share/php:/tmp:/dev/random:/dev/urandom";
            $dirty = true;
        }
        if ($dirty) {
            $this->record->save();
        }

        if ($this->isProxyType && Schema::hasTable('rivo_web_site_profiles')) {
            \RivoCP\Web\Models\WebSiteProfile::query()->updateOrCreate(
                ['web_domain_id' => (int) $this->record->domain_id],
                [
                    'server_id' => max(1, (int) ($this->record->server_id ?: 1)),
                    'web_stack' => 'app_proxy',
                    'websocket_enabled' => 'y',
                ]
            );
        }

        // Automatically import & sync Cloudflare DNS zone + records on website creation
        if (DnsModeResolver::isCloudflareActive() && Schema::hasTable('rivo_dns_providers')) {
            try {
                $provider = DnsProvider::withoutGlobalScopes()
                    ->where('driver', 'cloudflare')
                    ->where('active', 'y')
                    ->whereNotNull('api_token_enc')
                    ->where('api_token_enc', '!=', '')
                    ->orderByDesc('id')
                    ->first();
                if ($provider) {
                    app(CloudflareDnsDriver::class)->importManagedZones($provider, max(1, (int) ($this->record->server_id ?: 1)), [$domain]);
                }
            } catch (\Throwable) {
                // Best-effort DNS sync
            }
        }

        if ($this->shouldCreateDatabase && Schema::hasTable('rivo_database_instances')) {
            $slug = substr(preg_replace('/[^a-z0-9]+/', '_', $domain), 0, 24);
            $dbName = 'db_' . trim($slug, '_');
            $dbUser = 'u_' . trim($slug, '_');

            if (! DatabaseInstance::query()->where('name', $dbName)->where('engine', 'mariadb')->exists()) {
                $plainPassword = Str::password(20, symbols: false);
                DatabaseInstance::query()->create([
                    'server_id' => (int) ($this->record->server_id ?: 1),
                    'parent_domain_id' => (int) $this->record->domain_id,
                    'engine' => 'mariadb',
                    'port' => 3306,
                    'name' => $dbName,
                    'username' => $dbUser,
                    'password_hash' => Hash::make($plainPassword),
                    'backup_enabled' => 'y',
                    'active' => 'y',
                ]);

                Notification::make()
                    ->title(RivoLang::label('Datenbank mit angelegt', 'Database created'))
                    ->body(RivoLang::label(
                        "MariaDB-Datenbank {$dbName} (User: {$dbUser}) wurde angelegt.",
                        "MariaDB database {$dbName} (user: {$dbUser}) was automatically created."
                    ))
                    ->success()
                    ->send();
            }
        }

        if (! $this->shouldCreateMailDomain) {
            return;
        }

        if (MailDomain::query()->where('domain', $domain)->exists()) {
            Notification::make()
                ->title(RivoLang::label('E-Mail-Domain existiert bereits', 'Mail Domain already exists'))
                ->body(RivoLang::label(
                    "Für {$domain} ist bereits eine E-Mail-Domain vorhanden — übersprungen.",
                    "A mail domain for {$domain} already exists — skipped."
                ))
                ->info()
                ->send();

            return;
        }

        $mailServers = app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail');
        $fallbackServerId = array_key_first($mailServers) !== null
            ? (int) array_key_first($mailServers)
            : (int) ($this->record->server_id ?: 1);

        $mailDomain = MailDomain::query()->create([
            'server_id' => $this->mailServerId ?: $fallbackServerId,
            'domain' => $domain,
            'active' => 'y',
            'dkim' => 'y',
            'dkim_selector' => 'default',
        ]);

        app(AutoMailDnsProvisioner::class)->ensureDkimKeypair($mailDomain);

        Notification::make()
            ->title(RivoLang::label('E-Mail-Domain mit angelegt', 'Mail Domain created'))
            ->body(RivoLang::label(
                "Die E-Mail-Domain {$domain} wurde automatisch mit 2048-Bit DKIM angelegt.",
                "Mail domain {$domain} was automatically created with 2048-bit DKIM."
            ))
            ->success()
            ->send();
    }
}
