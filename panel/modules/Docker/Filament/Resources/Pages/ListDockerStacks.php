<?php

namespace RivoCP\Docker\Filament\Resources\Pages;

use App\Services\DatalogService;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;
use RivoCP\Docker\Filament\Resources\DockerStackResource;
use RivoCP\Docker\Services\DockerHostInspector;
use RivoCP\Docker\Services\DockerTemplateCatalog;

class ListDockerStacks extends ListRecords
{
    protected static string $resource = DockerStackResource::class;

    protected string $view = 'filament.pages.list-docker-stacks';

    public string $workspaceTab = 'overview';

    public ?string $selectedLogContainer = null;

    public string $containerLogsOutput = '';

    public function getTitle(): string
    {
        return RivoLang::label('Docker & Compose', 'Docker & Compose');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['overview', 'stacks', 'containers', 'resources'], true)) {
            $this->workspaceTab = $tab;
        }
    }

    public function runHostOperation(string $operation, array $extra = [], string $successTitle = 'Docker-Aktion eingereiht'): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        if (Schema::hasTable('sys_datalog')) {
            app(DatalogService::class)->record(
                table: 'rivo_docker_host',
                action: $operation === 'docker_install' ? 'i' : 'u',
                primaryField: 'server_id',
                primaryId: 1,
                oldRecord: [],
                newRecord: array_merge(['server_id' => 1, 'operation' => $operation], $extra),
                serverId: 1,
            );
        }

        Notification::make()
            ->title($successTitle)
            ->body('rivocpd führt die Aktion im Hintergrund aus.')
            ->success()
            ->send();
    }

    public function viewContainerLogs(string $containerId): void
    {
        abort_unless(auth()->user()?->typ === 'admin', 403);

        $this->selectedLogContainer = $containerId;
        $this->containerLogsOutput = DockerHostInspector::containerLogs($containerId, 120) ?: '(Keine Logs verfügbar)';
    }

    public function closeContainerLogs(): void
    {
        $this->selectedLogContainer = null;
        $this->containerLogsOutput = '';
    }

    public function containerAction(string $containerId, string $op): void
    {
        if (! in_array($op, ['docker_container_start', 'docker_container_stop', 'docker_container_restart'], true)) {
            return;
        }
        $labels = [
            'docker_container_start' => 'Container-Start eingereiht',
            'docker_container_stop' => 'Container-Stop eingereiht',
            'docker_container_restart' => 'Container-Neustart eingereiht',
        ];
        $this->runHostOperation($op, ['target' => $containerId], $labels[$op]);
    }

    public function removeImage(string $imageId): void
    {
        $this->runHostOperation('docker_image_rm', ['target' => $imageId], 'Image-Löschung eingereiht');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(RivoLang::label('Neuer Docker-Stack', 'New Docker Stack'))
                ->icon(Heroicon::OutlinedPlus),
            Action::make('docker_system_prune')
                ->label(RivoLang::label('Images & Cache bereinigen', 'Prune Unused Images'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Entfernt ungenutzte Docker-Images, gestoppte Container und Build-Cache (laufende Stacks & benannte Volumes bleiben unberührt).')
                ->action(fn () => $this->runHostOperation('docker_system_prune', [], 'Docker System-Bereinigung (prune) eingereiht')),
        ];
    }

    protected function getViewData(): array
    {
        $host = DockerHostInspector::hostSummary();
        $allTemplates = DockerTemplateCatalog::templates();
        $featuredKeys = ['vaultwarden', 'uptime-kuma', 'n8n', 'forgejo', 'paperless-ngx', 'umami'];
        $quickTemplates = [];
        foreach ($featuredKeys as $k) {
            if (isset($allTemplates[$k])) {
                $quickTemplates[$k] = $allTemplates[$k];
            }
        }
        if ($quickTemplates === []) {
            $quickTemplates = array_slice($allTemplates, 0, 6, true);
        }

        return [
            'host' => $host,
            'quickTemplates' => $quickTemplates,
            'containers' => $this->workspaceTab === 'containers' && $host['running'] ? DockerHostInspector::allContainers() : [],
            'images' => $this->workspaceTab === 'resources' && $host['running'] ? DockerHostInspector::allImages() : [],
            'volumes' => $this->workspaceTab === 'resources' && $host['running'] ? DockerHostInspector::allVolumes() : [],
            'networks' => $this->workspaceTab === 'resources' && $host['running'] ? DockerHostInspector::allNetworks() : [],
            'createStackBaseUrl' => DockerStackResource::getUrl('create'),
        ];
    }
}
