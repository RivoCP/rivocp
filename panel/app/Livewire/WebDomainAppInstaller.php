<?php

namespace App\Livewire;

use App\Models\WebDomain;
use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use RivoCP\AppInstaller\Models\AppInstallation;
use RivoCP\AppInstaller\Services\AppCatalog;

class WebDomainAppInstaller extends Component
{
    public int $webDomainId = 0;

    public string $selectedApp = 'wordpress';

    public string $selectedCategory = 'all';

    public string $adminEmail = '';

    public string $siteTitle = '';

    public string $installPath = '/web';

    public function mount(int $webDomainId = 0): void
    {
        $this->webDomainId = $webDomainId;
        $domain = WebDomain::query()->find($webDomainId);
        $this->adminEmail = 'admin@'.($domain?->domain ?? 'example.org');
        $this->siteTitle = $domain?->domain ?? 'RivoCP Website';
    }

    public function refreshCatalog(): void
    {
        $catalog = AppCatalog::refresh();

        Notification::make()
            ->title('App-Katalog aktualisiert')
            ->body(count($catalog).' kuratierte 1-Klick-Apps aus RivoCP/registry geladen.')
            ->success()
            ->send();
    }

    public function installApp(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $catalog = AppCatalog::all();
        if (! array_key_exists($this->selectedApp, $catalog)) {
            return;
        }
        $domain = WebDomain::query()->find($this->webDomainId);
        if (! $domain) {
            return;
        }
        if ($user->typ !== 'admin' && (int) $domain->sys_groupid !== (int) $user->default_group) {
            abort(403);
        }
        if (($domain->routing_mode ?? 'standard') === 'proxy') {
            Notification::make()
                ->title('1-Klick-Apps im Reverse-Proxy-Modus nicht verfügbar')
                ->body('Bitte stelle den Routing-Modus im Tab „Webserver & Routing“ zuerst auf Standard/PHP um.')
                ->warning()
                ->send();

            return;
        }
        if (($domain->php ?? 'php-fpm') === 'no') {
            Notification::make()
                ->title('PHP ist für diese Domain deaktiviert')
                ->body('Bitte aktiviere zuerst PHP-FPM im Tab „Domain & PHP“, bevor du eine PHP-App installierst.')
                ->warning()
                ->send();

            return;
        }

        $meta = $catalog[$this->selectedApp];
        $cleanPath = '/'.ltrim(preg_replace('/[^a-zA-Z0-9_\/-]/', '', $this->installPath) ?: 'web', '/');
        $dbName = $meta['needs_db'] ? 'c'.max(1, (int) $domain->sys_groupid).'_'.$this->selectedApp.'_'.$domain->domain_id : null;
        $adminUrl = 'https://'.$domain->domain.$meta['admin_path'];

        $instId = 0;
        if (Schema::hasTable('rivo_app_installations')) {
            $inst = AppInstallation::query()->create([
                'server_id' => (int) ($domain->server_id ?: 1),
                'web_domain_id' => (int) $domain->domain_id,
                'domain' => (string) $domain->domain,
                'app_slug' => $this->selectedApp,
                'app_name' => $meta['name'],
                'app_version' => $meta['version'],
                'install_path' => $cleanPath,
                'database_name' => $dbName,
                'admin_email' => trim($this->adminEmail) ?: 'admin@'.$domain->domain,
                'admin_url' => $adminUrl,
                'status' => 'queued',
            ]);
            $instId = (int) $inst->id;
        }

        // Automatically align domain VHost profile if column exists
        if (Schema::hasColumn('web_domain', 'vhost_profile') && $meta['vhost_profile'] !== 'default') {
            $domain->vhost_profile = $meta['vhost_profile'];
            $domain->save();
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_app_installations',
                action: 'i',
                primaryField: 'id',
                primaryId: max(1, $instId),
                oldRecord: [],
                newRecord: [
                    'id' => $instId,
                    'web_domain_id' => (int) $domain->domain_id,
                    'domain' => (string) $domain->domain,
                    'document_root' => (string) ($domain->document_root ?: '/var/www/clients/client1/web'.$domain->domain_id),
                    'system_user' => (string) ($domain->system_user ?: 'web'.$domain->domain_id),
                    'system_group' => (string) ($domain->system_group ?: 'client1'),
                    'app_slug' => $this->selectedApp,
                    'install_path' => $cleanPath,
                    'needs_db' => $meta['needs_db'] ? 'y' : 'n',
                    'database_name' => $dbName ?? '',
                    'admin_email' => trim($this->adminEmail) ?: 'admin@'.$domain->domain,
                    'site_title' => trim($this->siteTitle) ?: $domain->domain,
                    'vhost_profile' => $meta['vhost_profile'],
                    'source_type' => $meta['source_type'] ?? 'archive',
                    'source_url' => $meta['source_url'] ?? '',
                    'composer_package' => $meta['composer_package'] ?? '',
                    'github_repo' => $meta['github_repo'] ?? '',
                    'github_asset_pattern' => $meta['github_asset_pattern'] ?? '',
                ],
                serverId: (int) ($domain->server_id ?: 1),
            );
        }

        Notification::make()
            ->title("{$meta['name']}-Installation für {$domain->domain} gestartet")
            ->body("rivocpd lädt {$meta['name']} direkt von der offiziellen Quelle, legt bei Bedarf die MariaDB-Datenbank an und setzt VHost-Profil „{$meta['vhost_profile']}“.")
            ->success()
            ->send();
    }

    public function render()
    {
        $catalog = AppCatalog::all();
        $categories = collect($catalog)->pluck('category')->unique()->values()->all();
        $filtered = $this->selectedCategory === 'all'
            ? $catalog
            : array_filter($catalog, fn (array $app): bool => $app['category'] === $this->selectedCategory);

        $installations = Schema::hasTable('rivo_app_installations')
            ? AppInstallation::query()
                ->where('web_domain_id', $this->webDomainId)
                ->latest('id')
                ->limit(10)
                ->get()
            : collect();

        return view('livewire.web-domain-app-installer', [
            'catalog' => $catalog,
            'filteredCatalog' => $filtered,
            'categories' => $categories,
            'installations' => $installations,
        ]);
    }
}
