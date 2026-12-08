<?php

namespace RivoCP\Docker\Filament\Resources\Pages;

use App\Services\DatalogService;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\Docker\Filament\Resources\DockerStackResource;
use RivoCP\Docker\Services\DockerHostInspector;

class ListDockerStacks extends ListRecords
{
    protected static string $resource = DockerStackResource::class;

    public function getSubheading(): string | Htmlable | null
    {
        $host = DockerHostInspector::hostSummary();

        if (! $host['installed']) {
            return new HtmlString(
                '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:6px;">'
                . WebDomainStatusInspector::renderBadge('Docker Engine nicht installiert', 'fa-solid fa-triangle-exclamation', 'amber')->toHtml()
                . '</div>'
            );
        }

        $parts = [
            WebDomainStatusInspector::renderBadge(
                $host['running'] ? ('Docker ' . $host['version']) : 'Docker gestoppt',
                $host['running'] ? 'fa-brands fa-docker' : 'fa-solid fa-circle-xmark',
                $host['running'] ? 'emerald' : 'red'
            )->toHtml(),
        ];

        if ($host['compose_version'] !== '') {
            $parts[] = WebDomainStatusInspector::renderBadge('Compose ' . $host['compose_version'], 'fa-solid fa-layer-group', 'sky')->toHtml();
        }

        $parts[] = WebDomainStatusInspector::renderBadge(
            $host['containers_running'] . '/' . $host['containers_total'] . ' Container',
            'fa-solid fa-cubes',
            'slate'
        )->toHtml();

        $parts[] = WebDomainStatusInspector::renderBadge(
            $host['images'] . ' Images · ' . $host['volumes'] . ' Volumes',
            'fa-solid fa-hard-drive',
            'slate'
        )->toHtml();

        return new HtmlString('<div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:6px;">' . implode('', $parts) . '</div>');
    }

    protected function getHeaderActions(): array
    {
        $host = DockerHostInspector::hostSummary();

        $actions = [
            CreateAction::make()
                ->label(RivoLang::label('Neuer Docker-Stack', 'New Docker Stack'))
                ->icon(Heroicon::OutlinedPlus),
        ];

        if (! $host['installed']) {
            $actions[] = Action::make('install_docker_engine')
                ->label(RivoLang::label('Docker Engine installieren', 'Install Docker Engine'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Installiert Docker Engine + Docker Compose v2 über das offizielle Repository via rivocpd.')
                ->action(function (): void {
                    if (Schema::hasTable('sys_datalog')) {
                        app(DatalogService::class)->record(
                            table: 'rivo_docker_host',
                            action: 'i',
                            primaryField: 'server_id',
                            primaryId: 1,
                            oldRecord: [],
                            newRecord: ['server_id' => 1, 'operation' => 'docker_install'],
                            serverId: 1,
                        );
                    }
                    Notification::make()
                        ->title('Docker Engine Installation eingereiht')
                        ->body('rivocpd installiert Docker Engine & Compose v2 im Hintergrund.')
                        ->success()
                        ->send();
                });
        } else {
            $actions[] = Action::make('docker_system_prune')
                ->label(RivoLang::label('Images & Cache bereinigen', 'Prune Unused Images'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Entfernt ungenutzte Docker-Images, gestoppte Container und Build-Cache (laufende Stacks & benannte Volumes bleiben unberührt).')
                ->action(function (): void {
                    if (Schema::hasTable('sys_datalog')) {
                        app(DatalogService::class)->record(
                            table: 'rivo_docker_host',
                            action: 'u',
                            primaryField: 'server_id',
                            primaryId: 1,
                            oldRecord: [],
                            newRecord: ['server_id' => 1, 'operation' => 'docker_system_prune'],
                            serverId: 1,
                        );
                    }
                    Notification::make()
                        ->title('Docker System-Bereinigung (prune) eingereiht')
                        ->success()
                        ->send();
                });
        }

        return $actions;
    }
}
