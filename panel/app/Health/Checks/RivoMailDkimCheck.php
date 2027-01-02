<?php

namespace App\Health\Checks;

use App\Support\RivoLang;
use Illuminate\Support\Facades\DB;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

class RivoMailDkimCheck extends Check
{
    public function run(): Result
    {
        $result = Result::make();

        try {
            $total = (int) DB::table('mail_domain')->where('active', 'y')->count();
            if ($total === 0) {
                return $result->ok()->shortSummary(RivoLang::label('Keine Mail-Domains', 'No mail domains'));
            }

            $withDkim = (int) DB::table('mail_domain')
                ->where('active', 'y')
                ->where('dkim', 'y')
                ->count();

            $missing = $total - $withDkim;
            $result->meta(['total' => $total, 'with_dkim' => $withDkim, 'missing_dkim' => $missing]);

            if ($missing > 0) {
                return $result
                    ->warning(RivoLang::label("{$missing} von {$total} Mail-Domain(s) ohne aktives DKIM", "{$missing} of {$total} mail domain(s) missing DKIM"))
                    ->shortSummary("{$withDkim}/{$total} DKIM");
            }

            return $result
                ->ok()
                ->shortSummary(RivoLang::label("{$withDkim}/{$total} Domains mit DKIM", "{$withDkim}/{$total} domains with DKIM"));
        } catch (\Throwable) {
            return $result->ok()->shortSummary('—');
        }
    }
}
