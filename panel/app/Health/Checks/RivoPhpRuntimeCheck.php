<?php

namespace App\Health\Checks;

use App\Support\RivoLang;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

class RivoPhpRuntimeCheck extends Check
{
    public function run(): Result
    {
        $result = Result::make();
        $unwritable = [];

        foreach ([storage_path(), storage_path('framework/cache'), storage_path('logs'), base_path('bootstrap/cache')] as $dir) {
            if (is_dir($dir) && ! is_writable($dir)) {
                $unwritable[] = basename($dir);
            }
        }

        $opcache = function_exists('opcache_get_status') && is_array(@opcache_get_status(false));
        $result->meta([
            'php_version' => PHP_VERSION,
            'opcache_enabled' => $opcache,
            'unwritable' => $unwritable,
        ]);

        if ($unwritable !== []) {
            $list = implode(', ', $unwritable);

            return $result
                ->failed(RivoLang::label("Verzeichnis(se) nicht beschreibbar: {$list}", "Directory not writable: {$list}"))
                ->shortSummary(RivoLang::label('Rechtefehler', 'Permissions error'));
        }

        return $result
            ->ok()
            ->shortSummary('PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION . ($opcache ? ' · OPcache' : ''));
    }
}
