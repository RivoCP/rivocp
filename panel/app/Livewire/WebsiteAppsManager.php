<?php

namespace App\Livewire;

use App\Models\WebDomain;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class WebsiteAppsManager extends Component
{
    public WebDomain $record;

    /**
     * @return array<int, array{id: string, name: string, category: string, description: string, php: string, icon: string}>
     */
    public function catalog(): array
    {
        return [
            [
                'id' => 'wordpress',
                'name' => 'WordPress',
                'category' => 'CMS & Blog',
                'description' => 'Neueste WordPress-Version direkt nach /web entpacken inkl. gehärteter wp-config-Vorlage.',
                'php' => 'PHP 8.2+',
                'icon' => 'fa-brands fa-wordpress',
            ],
            [
                'id' => 'nextcloud',
                'name' => 'Nextcloud Hub',
                'category' => 'Cloud & Groupware',
                'description' => 'Eigene DSGVO-konforme Cloud für Dateien, Kalender (CalDAV), Kontakte (CardDAV) & Talk.',
                'php' => 'PHP 8.3+',
                'icon' => 'fa-solid fa-cloud',
            ],
            [
                'id' => 'laravel',
                'name' => 'Laravel Skeleton',
                'category' => 'PHP Framework',
                'description' => 'Frisches Laravel-Projekt mit /public-Docroot-Anpassung und Composer-Setup.',
                'php' => 'PHP 8.4+',
                'icon' => 'fa-brands fa-laravel',
            ],
            [
                'id' => 'matomo',
                'name' => 'Matomo Analytics',
                'category' => 'DSGVO Analytics',
                'description' => 'Datenschutzfreundliche Web-Analyse ohne Drittanbieter-Cookies direkt auf deiner Domain.',
                'php' => 'PHP 8.2+',
                'icon' => 'fa-solid fa-chart-line',
            ],
        ];
    }

    public function mount(): void
    {
        $this->authorizeRecord();
    }

    public function installApp(string $appId): void
    {
        $this->authorizeRecord();
        $valid = collect($this->catalog())->firstWhere('id', $appId);
        if (! $valid) {
            return;
        }

        if (Schema::hasTable('sys_remoteaction')) {
            DB::table('sys_remoteaction')->insert([
                'server_id' => (int) ($this->record->server_id ?: 1),
                'tstamp' => time(),
                'action_type' => 'rivo_app_install',
                'action_param' => json_encode([
                    'app' => $appId,
                    'domain_id' => (int) $this->record->domain_id,
                    'domain' => (string) $this->record->domain,
                    'document_root' => (string) ($this->record->document_root ?? ''),
                ], JSON_UNESCAPED_SLASHES),
                'action_state' => 'pending',
                'response' => '',
            ]);
        }

        Notification::make()
            ->title("{$valid['name']}-Installation für {$this->record->domain} eingereiht")
            ->body('Der Installationsauftrag wurde an den Server übergeben.')
            ->success()
            ->send();
    }

    private function authorizeRecord(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        if ($user->isAdmin()) {
            return;
        }
        abort_unless(in_array((int) ($this->record->sys_groupid ?? 0), $user->accessibleGroupIds(), true), 403);
    }

    public function render()
    {
        return view('livewire.website-apps-manager', [
            'apps' => $this->catalog(),
        ]);
    }
}
