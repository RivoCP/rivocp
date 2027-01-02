<?php

namespace App\Health\Checks;

use App\Services\UpdateCatalogService;
use App\Support\RivoLang;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

class RivoPatchStatusCheck extends Check
{
    public function run(): Result
    {
        $result = Result::make();

        try {
            $summary = app(UpdateCatalogService::class)->pendingBannerSummary();
            if ($summary === null) {
                return $result
                    ->ok()
                    ->shortSummary(RivoLang::label('Aktuell · 0 offen', 'Up to date · 0 pending'));
            }

            $count = (int) $summary['count'];
            $topId = (string) ($summary['top_patch']['id'] ?? '');
            $sev = (string) $summary['severity'];

            if ($sev === 'critical') {
                return $result
                    ->failed(RivoLang::label("Kritisches Sicherheits-Update {$topId} verfügbar ({$count} offen)", "Critical security patch {$topId} available ({$count} pending)"))
                    ->shortSummary(RivoLang::label("{$count} kritisch", "{$count} critical"));
            }

            return $result
                ->warning(RivoLang::label("Micro-Patch {$topId} verfügbar ({$count} offen)", "Micro-patch {$topId} available ({$count} pending)"))
                ->shortSummary(RivoLang::label("{$count} Patch(es) offen", "{$count} patch(es) pending"));
        } catch (\Throwable) {
            return $result->ok()->shortSummary('—');
        }
    }
}
