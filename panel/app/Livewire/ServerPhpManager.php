<?php

namespace App\Livewire;

use App\Services\DatalogService;
use App\Services\PhpManagerService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class ServerPhpManager extends Component
{
    public int $serverId = 1;

    public string $selectedVersion = '8.6';

    public string $memoryLimit = '256M';

    public string $uploadMaxFilesize = '64M';

    public string $postMaxSize = '64M';

    public string $maxExecutionTime = '120';

    public string $maxInputTime = '60';

    public string $maxInputVars = '3000';

    public string $maxFileUploads = '20';

    public string $dateTimezone = 'UTC';

    public bool $displayErrors = false;

    public bool $opcacheEnable = true;

    public string $opcacheMemory = '128';

    public string $opcacheMaxFiles = '10000';

    public string $opcacheRevalidateFreq = '2';

    public string $disableFunctions = '';

    public string $extSearch = '';

    public string $extFilter = 'all'; // all | installed | available

    /** @var array<string, bool> */
    public array $selectedExtensions = [];

    public function mount(int $serverId = 1, ?string $initialVersion = null): void
    {
        $this->serverId = $serverId;
        $versions = PhpManagerService::installedVersions();
        if ($initialVersion !== null && in_array($initialVersion, $versions, true)) {
            $this->selectedVersion = $initialVersion;
        } else {
            $this->selectedVersion = $versions[0] ?? '8.6';
        }
        $this->loadIni();
        $this->syncSelectedExtensions();
    }

    public function selectVersion(string $version): void
    {
        if (! in_array($version, PhpManagerService::SUPPORTED_VERSIONS, true)) {
            return;
        }
        $this->selectedVersion = $version;
        $this->loadIni();
        $this->syncSelectedExtensions();
    }

    private function syncSelectedExtensions(): void
    {
        $all = PhpManagerService::availableExtensions($this->selectedVersion);
        $this->selectedExtensions = [];
        foreach ($all as $extKey => $meta) {
            $this->selectedExtensions[$extKey] = ! empty($meta['installed']);
        }
    }

    public function applySelectedExtensions(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        if (! in_array($this->selectedVersion, PhpManagerService::SUPPORTED_VERSIONS, true)) {
            return;
        }

        $all = PhpManagerService::availableExtensions($this->selectedVersion);
        $toInstall = [];
        $toRemove = [];

        foreach ($all as $extKey => $meta) {
            $currentlyInstalled = ! empty($meta['installed']);
            $wanted = ! empty($this->selectedExtensions[$extKey]);
            if ($wanted && ! $currentlyInstalled) {
                $toInstall[] = $extKey;
            } elseif (! $wanted && $currentlyInstalled) {
                $toRemove[] = $extKey;
            }
        }

        if ($toInstall === [] && $toRemove === []) {
            Notification::make()
                ->title('Keine Änderungen ausgewählt')
                ->info()
                ->send();

            return;
        }

        if (Schema::hasTable('sys_datalog')) {
            foreach ($toInstall as $ext) {
                app(DatalogService::class)->record(
                    table: 'rivo_php_ops',
                    action: 'i',
                    primaryField: 'server_id',
                    primaryId: $this->serverId,
                    oldRecord: [],
                    newRecord: [
                        'server_id' => $this->serverId,
                        'operation' => 'php_ext_install',
                        'php_version' => $this->selectedVersion,
                        'extension' => $ext,
                    ],
                    serverId: $this->serverId,
                );
            }
            foreach ($toRemove as $ext) {
                app(DatalogService::class)->record(
                    table: 'rivo_php_ops',
                    action: 'd',
                    primaryField: 'server_id',
                    primaryId: $this->serverId,
                    oldRecord: [],
                    newRecord: [
                        'server_id' => $this->serverId,
                        'operation' => 'php_ext_remove',
                        'php_version' => $this->selectedVersion,
                        'extension' => $ext,
                    ],
                    serverId: $this->serverId,
                );
            }
        }

        $parts = [];
        if ($toInstall !== []) {
            $parts[] = count($toInstall) . ' installieren (' . implode(', ', $toInstall) . ')';
        }
        if ($toRemove !== []) {
            $parts[] = count($toRemove) . ' entfernen (' . implode(', ', $toRemove) . ')';
        }

        Notification::make()
            ->title("PHP {$this->selectedVersion} Extensions in Warteschlange")
            ->body(implode(' · ', $parts) . ' — rivocpd aktualisiert PHP-FPM automatisch.')
            ->success()
            ->send();

        $this->dispatch('close-modal', id: 'php-extensions-modal-' . $this->getId());
    }

    private const RECOMMENDED_DISABLE_FUNCTIONS = 'exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,show_source';

    private function loadIni(): void
    {
        $ini = PhpManagerService::readIniSettings($this->selectedVersion);
        $this->memoryLimit = $ini['memory_limit'];
        $this->uploadMaxFilesize = $ini['upload_max_filesize'];
        $this->postMaxSize = $ini['post_max_size'];
        $this->maxExecutionTime = $ini['max_execution_time'];
        $this->maxInputTime = $ini['max_input_time'];
        $this->maxInputVars = $ini['max_input_vars'];
        $this->maxFileUploads = $ini['max_file_uploads'];
        $this->dateTimezone = $ini['date_timezone'];
        $this->displayErrors = $ini['display_errors'];
        $this->opcacheEnable = $ini['opcache_enable'];
        $this->opcacheMemory = $ini['opcache_memory'];
        $this->opcacheMaxFiles = $ini['opcache_max_files'];
        $this->opcacheRevalidateFreq = $ini['opcache_revalidate_freq'];
        $this->disableFunctions = $ini['disable_functions'] !== ''
            ? $ini['disable_functions']
            : self::RECOMMENDED_DISABLE_FUNCTIONS;
    }

    public function fillRecommendedDisableFunctions(): void
    {
        $this->disableFunctions = self::RECOMMENDED_DISABLE_FUNCTIONS;
    }

    public function toggleExtension(string $ext, bool $install): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        $available = PhpManagerService::availableExtensions($this->selectedVersion);
        if (! isset($available[$ext]) || ! in_array($this->selectedVersion, PhpManagerService::SUPPORTED_VERSIONS, true)) {
            return;
        }

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_php_ops',
                action: $install ? 'i' : 'd',
                primaryField: 'server_id',
                primaryId: $this->serverId,
                oldRecord: [],
                newRecord: [
                    'server_id' => $this->serverId,
                    'operation' => $install ? 'php_ext_install' : 'php_ext_remove',
                    'php_version' => $this->selectedVersion,
                    'extension' => $ext,
                ],
                serverId: $this->serverId,
            );
        }

        Notification::make()
            ->title(($install ? 'Installation' : 'Entfernung') . " von php{$this->selectedVersion}-{$ext} gestartet")
            ->body("rivocpd aktualisiert PHP {$this->selectedVersion} und lädt PHP-FPM automatisch neu.")
            ->success()
            ->send();
    }

    public function saveIniSettings(): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        $payload = [
            'server_id' => $this->serverId,
            'operation' => 'php_ini_update',
            'php_version' => $this->selectedVersion,
            'memory_limit' => preg_replace('/[^0-9MGKmgk-]/', '', $this->memoryLimit) ?: '256M',
            'upload_max_filesize' => preg_replace('/[^0-9MGKmgk]/', '', $this->uploadMaxFilesize) ?: '64M',
            'post_max_size' => preg_replace('/[^0-9MGKmgk]/', '', $this->postMaxSize) ?: '64M',
            'max_execution_time' => (string) clamp((int) $this->maxExecutionTime, 10, 3600),
            'max_input_time' => (string) clamp((int) $this->maxInputTime, -1, 3600),
            'max_input_vars' => (string) clamp((int) $this->maxInputVars, 1000, 50000),
            'max_file_uploads' => (string) clamp((int) $this->maxFileUploads, 1, 500),
            'date_timezone' => preg_replace('/[^A-Za-z0-9_\/+-]/', '', $this->dateTimezone) ?: 'UTC',
            'display_errors' => $this->displayErrors ? 'On' : 'Off',
            'opcache_enable' => $this->opcacheEnable ? '1' : '0',
            'opcache_memory' => (string) clamp((int) $this->opcacheMemory, 32, 2048),
            'opcache_max_files' => (string) clamp((int) $this->opcacheMaxFiles, 1000, 100000),
            'opcache_revalidate_freq' => (string) clamp((int) $this->opcacheRevalidateFreq, 0, 3600),
            'disable_functions' => preg_replace('/[^a-zA-Z0-9_,]/', '', $this->disableFunctions),
        ];

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_php_ops',
                action: 'u',
                primaryField: 'server_id',
                primaryId: $this->serverId,
                oldRecord: [],
                newRecord: $payload,
                serverId: $this->serverId,
            );
        }

        Notification::make()
            ->title("php.ini für PHP {$this->selectedVersion} gespeichert")
            ->body("rivocpd schreibt /etc/php/{$this->selectedVersion}/fpm/conf.d/99-rivocp-custom.ini und lädt PHP-FPM neu.")
            ->success()
            ->send();
    }

    public function applyPreset(string $preset): void
    {
        match ($preset) {
            'cms' => (function (): void {
                $this->memoryLimit = '256M';
                $this->uploadMaxFilesize = '64M';
                $this->postMaxSize = '64M';
                $this->maxFileUploads = '30';
                $this->maxExecutionTime = '120';
                $this->maxInputTime = '120';
                $this->maxInputVars = '3000';
                $this->opcacheEnable = true;
                $this->opcacheMemory = '128';
                $this->displayErrors = false;
            })(),
            'heavy' => (function (): void {
                $this->memoryLimit = '512M';
                $this->uploadMaxFilesize = '256M';
                $this->postMaxSize = '256M';
                $this->maxFileUploads = '100';
                $this->maxExecutionTime = '300';
                $this->maxInputTime = '300';
                $this->maxInputVars = '5000';
                $this->opcacheEnable = true;
                $this->opcacheMemory = '256';
                $this->displayErrors = false;
            })(),
            'hardened' => (function (): void {
                $this->displayErrors = false;
                $this->opcacheEnable = true;
                $this->disableFunctions = 'exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,show_source';
            })(),
            default => null,
        };

        Notification::make()
            ->title('Preset übernommen — jetzt noch auf „php.ini speichern“ klicken')
            ->info()
            ->send();
    }

    public function render()
    {
        $installedVersions = PhpManagerService::installedVersions();
        $loaded = PhpManagerService::loadedModules($this->selectedVersion);
        $allExts = PhpManagerService::availableExtensions($this->selectedVersion);
        $q = strtolower(trim($this->extSearch));

        $filteredExts = array_filter($allExts, function (array $meta, string $extKey) use ($q): bool {
            if ($this->extFilter === 'installed' && ! $meta['installed']) {
                return false;
            }
            if ($this->extFilter === 'available' && $meta['installed']) {
                return false;
            }
            if ($q !== '') {
                $hay = strtolower($extKey . ' ' . $meta['label'] . ' ' . $meta['desc'] . ' ' . ($meta['version'] ?? ''));

                return str_contains($hay, $q);
            }

            return true;
        }, ARRAY_FILTER_USE_BOTH);

        $installedList = array_filter($filteredExts, static fn (array $m): bool => ! empty($m['installed']));
        $availableList = array_filter($filteredExts, static fn (array $m): bool => empty($m['installed']));

        return view('livewire.server-php-manager', [
            'installedVersions' => $installedVersions,
            'catalog' => $filteredExts,
            'installedCatalog' => $installedList,
            'availableCatalog' => $availableList,
            'allInstalledCatalog' => array_filter($allExts, static fn (array $m): bool => ! empty($m['installed'])),
            'totalExtensions' => count($allExts),
            'installedExtensionsCount' => count(array_filter($allExts, static fn (array $m): bool => ! empty($m['installed']))),
            'loadedModules' => $loaded,
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }
}
