<?php

namespace RivoCP\Docker\Filament\Resources\Pages;

use App\Models\DockerStack;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RivoCP\Docker\Filament\Resources\DockerStackResource;
use RivoCP\Docker\Services\DockerTemplateCatalog;

class CreateDockerStack extends CreateRecord
{
    protected static string $resource = DockerStackResource::class;

    protected function fillForm(): void
    {
        parent::fillForm();

        $tplKey = trim((string) request()->query('template', ''));
        if ($tplKey !== '') {
            $tpl = DockerTemplateCatalog::instantiate($tplKey);
            if (is_array($tpl)) {
                $this->form->fill(array_merge($this->form->getRawState(), [
                    'app_template' => $tplKey,
                    'stack_name' => $tpl['stack_name'],
                    'internal_port' => $tpl['port'],
                    'memory_limit' => $tpl['memory'],
                    'compose_yaml' => $tpl['compose'],
                    'env_vars_plain' => $tpl['env'],
                ]));
            }
        }
    }

    protected function afterCreate(): void
    {
        /** @var DockerStack $record */
        $record = $this->record;
        $rawEnv = (string) ($this->data['env_vars_plain'] ?? '');
        if (trim($rawEnv) !== '') {
            $record->setPlainEnvVars($rawEnv);
            $record->save();
        }
        $record->ensureWebhookSecret();

        if (Schema::hasTable('rivo_docker_deployments')) {
            DB::table('rivo_docker_deployments')->insert([
                'stack_id' => (int) $record->id,
                'server_id' => (int) ($record->server_id ?: 1),
                'trigger_type' => 'initial_create',
                'triggered_by' => (string) (auth()->user()?->username ?? 'admin'),
                'status' => 'queued',
                'compose_snapshot' => (string) $record->compose_yaml,
                'created_at' => now(),
            ]);
        }
    }
}
