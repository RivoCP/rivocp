<?php

namespace RivoCP\Docker\Filament\Resources\Pages;

use App\Models\DockerStack;
use App\Services\DatalogService;
use App\Support\RivoLang;
use App\Support\WebDomainStatusInspector;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use RivoCP\Docker\Filament\Resources\DockerStackResource;

class EditDockerStack extends EditRecord
{
    protected static string $resource = DockerStackResource::class;

    public function getTitle(): string | Htmlable
    {
        $name = trim((string) ($this->record?->stack_name ?? ''));

        return $name !== '' ? $name : parent::getTitle();
    }

    public function getSubheading(): string | Htmlable | null
    {
        if (! $this->record instanceof DockerStack) {
            return null;
        }

        $running = ($this->record->desired_state ?? 'running') === 'running';
        $parts = [
            WebDomainStatusInspector::renderBadge(
                $running ? 'Running' : 'Stopped',
                $running ? 'fa-solid fa-circle-play' : 'fa-solid fa-circle-stop',
                $running ? 'emerald' : 'slate'
            )->toHtml(),
            WebDomainStatusInspector::renderBadge(
                strtoupper((string) ($this->record->proxy_mode ?: 'nginx')) . ' :' . (int) $this->record->internal_port,
                'fa-solid fa-network-wired',
                'sky'
            )->toHtml(),
        ];

        if (filled($this->record->domain)) {
            $parts[] = WebDomainStatusInspector::renderBadge((string) $this->record->domain, 'fa-solid fa-globe', 'slate')->toHtml();
        }

        return new HtmlString('<div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:6px;">' . implode('', $parts) . '</div>');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('redeploy_now')
                ->label(RivoLang::label('Neu deployen', 'Redeploy'))
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('primary')
                ->action(function (): void {
                    /** @var DockerStack $record */
                    $record = $this->record;
                    if (Schema::hasTable('rivo_docker_deployments')) {
                        DB::table('rivo_docker_deployments')->insert([
                            'stack_id' => (int) $record->id,
                            'server_id' => (int) ($record->server_id ?: 1),
                            'trigger_type' => 'manual',
                            'triggered_by' => (string) (auth()->user()?->username ?? 'admin'),
                            'status' => 'queued',
                            'compose_snapshot' => (string) $record->compose_yaml,
                            'created_at' => now(),
                        ]);
                    }
                    if (Schema::hasTable('sys_datalog')) {
                        app(DatalogService::class)->record(
                            table: 'rivo_docker_stacks',
                            action: 'u',
                            primaryField: 'id',
                            primaryId: (int) $record->id,
                            oldRecord: [],
                            newRecord: array_merge($record->toArray(), ['action_trigger' => 'redeploy']),
                            serverId: (int) ($record->server_id ?: 1),
                        );
                    }
                    Notification::make()->title("Stack „{$record->stack_name}“ wird neu deployed")->success()->send();
                }),
            Action::make('rotate_webhook_secret')
                ->label(RivoLang::label('Webhook-Secret erneuern', 'Rotate Webhook Secret'))
                ->icon(Heroicon::OutlinedKey)
                ->color('gray')
                ->action(function (): void {
                    /** @var DockerStack $record */
                    $record = $this->record;
                    $record->webhook_secret_encrypted = null;
                    $secret = $record->ensureWebhookSecret();
                    Notification::make()
                        ->title('Neues Git-Webhook-Secret generiert')
                        ->body($secret)
                        ->persistent()
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var DockerStack $record */
        $record = $this->record;
        if (array_key_exists('env_vars_plain', $this->data)) {
            $record->setPlainEnvVars((string) ($this->data['env_vars_plain'] ?? ''));
            $record->save();
        }
    }
}
