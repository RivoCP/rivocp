<?php

namespace App\Health\Checks;

use App\Support\RivoLang;
use Illuminate\Support\Facades\DB;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

class RivoAgentQueueCheck extends Check
{
    public function run(): Result
    {
        $result = Result::make();

        try {
            $staleCutoff = time() - 600;
            $pendingTotal = (int) DB::table('sys_datalog')->where('status', 'pending')->count();
            $stalePending = (int) DB::table('sys_datalog')
                ->where('status', 'pending')
                ->where('tstamp', '<', $staleCutoff)
                ->count();
            $recentErrors = (int) DB::table('sys_datalog')
                ->where('status', 'error')
                ->where('tstamp', '>=', time() - 86400)
                ->count();

            $result->meta([
                'pending' => $pendingTotal,
                'stale_pending' => $stalePending,
                'errors_24h' => $recentErrors,
            ]);

            if ($stalePending > 0) {
                return $result
                    ->failed(RivoLang::label("{$stalePending} Auftrag/Aufträge hängen > 10 Min. in sys_datalog", "{$stalePending} job(s) stuck > 10 min in sys_datalog"))
                    ->shortSummary(RivoLang::label("{$stalePending} blockiert", "{$stalePending} stuck"));
            }

            if ($recentErrors > 0) {
                return $result
                    ->warning(RivoLang::label("{$recentErrors} fehlgeschlagene(r) Auftrag/Aufträge in den letzten 24h", "{$recentErrors} failed job(s) in the last 24h"))
                    ->shortSummary(RivoLang::label("{$recentErrors} Fehler (24h)", "{$recentErrors} error(s) (24h)"));
            }

            return $result
                ->ok()
                ->shortSummary(RivoLang::label(
                    $pendingTotal === 0 ? 'Aktiv · Warteschlange leer' : "Aktiv · {$pendingTotal} offen",
                    $pendingTotal === 0 ? 'Active · Queue empty' : "Active · {$pendingTotal} pending"
                ));
        } catch (\Throwable $e) {
            return $result->failed($e->getMessage())->shortSummary('Fehler');
        }
    }
}
