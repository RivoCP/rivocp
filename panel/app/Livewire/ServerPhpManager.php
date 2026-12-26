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

    public string $selectedVersion = '8.5';

    public string $memoryLimit = '256M';

    public string $uploadMaxFilesize = '64M';

    public string $postMaxSize = '64M';

    public string $maxExecutionTime = '120';

    public string $maxInputVars = '3000';

    public string $disableFunctions = '';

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
    }

    public function selectVersion(string $version): void
    {
        if (! in_array($version, PhpManagerService::SUPPORTED_VERSIONS, true)) {
            return;
        }
        $this->selectedVersion = $version;
        $this->loadIni();
    }

    private function loadIni(): void
    {
        $ini = PhpManagerService::readIniSettings($this->selectedVersion);
        $this->memoryLimit = $ini['memory_limit'];
        $this->uploadMaxFilesize = $ini['upload_max_filesize'];
        $this->postMaxSize = $ini['post_max_size'];
        $this->maxExecutionTime = $ini['max_execution_time'];
        $this->maxInputVars = $ini['max_input_vars'];
        $this->disableFunctions = $ini['disable_functions'];
    }

    public function toggleExtension(string $ext, bool $install): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        $catalog = PhpManagerService::extensionCatalog();
        if (! isset($catalog[$ext]) || ! in_array($this->selectedVersion, PhpManagerService::SUPPORTED_VERSIONS, true)) {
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
            'max_execution_time' => (string) max(10, min(3600, (int) $this->maxExecutionTime)),
            'max_input_vars' => (string) max(1000, min(50000, (int) $this->maxInputVars)),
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

    public function render()
    {
        $installedVersions = PhpManagerService::installedVersions();
        $loaded = PhpManagerService::loadedModules($this->selectedVersion);

        return view('livewire.server-php-manager', [
            'installedVersions' => $installedVersions,
            'catalog' => PhpManagerService::extensionCatalog(),
            'loadedModules' => $loaded,
        ]);
    }
}
