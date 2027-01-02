<?php

namespace App\Health\Checks;

use App\Support\RivoLang;
use RivoCP\CrowdSec\Services\CrowdSecLapiClient;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

class RivoCrowdSecCheck extends Check
{
    public function run(): Result
    {
        $result = Result::make();

        if (! class_exists(CrowdSecLapiClient::class)) {
            return $result->ok()->shortSummary(RivoLang::label('Modul deaktiviert', 'Module disabled'));
        }

        try {
            $client = app(CrowdSecLapiClient::class);
            $creds = $client->detectLocalWatcherCredentials();
            if ($creds === null) {
                return $result
                    ->warning(RivoLang::label('Keine lokalen LAPI-Watcher-Zugangsdaten gefunden', 'No local LAPI watcher credentials found'))
                    ->shortSummary(RivoLang::label('Nicht konfiguriert', 'Not configured'));
            }

            $token = $client->getWatcherToken($creds['url'], $creds['login'], $creds['password']);
            if ($token === null) {
                return $result
                    ->failed(RivoLang::label("CrowdSec LAPI ({$creds['url']}) nicht erreichbar", "CrowdSec LAPI ({$creds['url']}) unreachable"))
                    ->shortSummary('Offline');
            }

            return $result
                ->ok()
                ->shortSummary(RivoLang::label('LAPI verbunden', 'LAPI connected'));
        } catch (\Throwable $e) {
            return $result->failed($e->getMessage())->shortSummary('Fehler');
        }
    }
}
