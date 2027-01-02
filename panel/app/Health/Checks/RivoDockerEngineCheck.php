<?php

namespace App\Health\Checks;

use App\Support\RivoLang;
use RivoCP\Docker\Services\DockerHostInspector;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

class RivoDockerEngineCheck extends Check
{
    public function run(): Result
    {
        $result = Result::make();

        if (! class_exists(DockerHostInspector::class)) {
            return $result->ok()->shortSummary(RivoLang::label('Modul deaktiviert', 'Module disabled'));
        }

        try {
            $s = DockerHostInspector::hostSummary();
            if (! $s['installed']) {
                return $result->ok()->shortSummary(RivoLang::label('Nicht installiert', 'Not installed'));
            }
            if (! $s['running']) {
                return $result
                    ->failed(RivoLang::label('Docker installiert, aber Engine/Socket nicht erreichbar', 'Docker installed, but engine/socket unreachable'))
                    ->shortSummary('Offline');
            }

            $ver = $s['version'] ?: 'ok';
            $running = (int) $s['containers_running'];
            $total = (int) $s['containers_total'];

            return $result
                ->ok()
                ->meta(['version' => $ver, 'containers_running' => $running, 'containers_total' => $total])
                ->shortSummary("v{$ver} · {$running}/{$total} Container");
        } catch (\Throwable $e) {
            return $result->failed($e->getMessage())->shortSummary('Fehler');
        }
    }
}
