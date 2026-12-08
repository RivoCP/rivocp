<?php

namespace App\Livewire;

use App\Models\MailDomain;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class MailDomainDmarcReportsManager extends Component
{
    public MailDomain $record;

    public string $rawXml = '';

    /** @var array<int, array<string, mixed>> */
    public array $reports = [];

    public int $sumMessages = 0;

    public int $sumSpfPass = 0;

    public int $sumDkimPass = 0;

    public int $sumFailed = 0;

    public function mount(): void
    {
        $this->loadReports();
    }

    public function loadReports(): void
    {
        $this->reports = [];
        $this->sumMessages = 0;
        $this->sumSpfPass = 0;
        $this->sumDkimPass = 0;
        $this->sumFailed = 0;

        if (! Schema::hasTable('rivo_dmarc_reports')) {
            return;
        }

        $domain = strtolower(trim((string) ($this->record->domain ?? '')));
        $rows = DB::table('rivo_dmarc_reports')
            ->where('domain', $domain)
            ->orderByDesc('date_end')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        foreach ($rows as $row) {
            $total = (int) $row->total_messages;
            $spf = (int) $row->spf_passed;
            $dkim = (int) $row->dkim_passed;
            $failed = (int) $row->dmarc_failed;

            $this->sumMessages += $total;
            $this->sumSpfPass += $spf;
            $this->sumDkimPass += $dkim;
            $this->sumFailed += $failed;

            $this->reports[] = [
                'id' => (int) $row->id,
                'org_name' => (string) $row->org_name,
                'report_id' => (string) $row->report_id,
                'date_begin' => (string) $row->date_begin,
                'date_end' => (string) $row->date_end,
                'total_messages' => $total,
                'spf_passed' => $spf,
                'dkim_passed' => $dkim,
                'dmarc_failed' => $failed,
                'sources' => json_decode((string) ($row->sources_json ?: '[]'), true) ?: [],
            ];
        }
    }

    public function importXml(): void
    {
        $xmlInput = trim($this->rawXml);
        if ($xmlInput === '') {
            Notification::make()->title('Bitte DMARC-RUA-XML einfügen')->warning()->send();

            return;
        }

        if (! Schema::hasTable('rivo_dmarc_reports')) {
            Notification::make()->title('Tabelle rivo_dmarc_reports fehlt')->danger()->send();

            return;
        }

        // Security: block XXE / external entities via LIBXML_NONET and rejecting DOCTYPE
        if (stripos($xmlInput, '<!DOCTYPE') !== false || stripos($xmlInput, '<!ENTITY') !== false) {
            Notification::make()->title('Ungültiges XML (DOCTYPE/ENTITY nicht erlaubt)')->danger()->send();

            return;
        }

        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlInput, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $xml instanceof \SimpleXMLElement || ! isset($xml->report_metadata)) {
            Notification::make()->title('Kein gültiger DMARC-RUA-Report (<feedback><report_metadata>)')->danger()->send();

            return;
        }

        $orgName = trim((string) ($xml->report_metadata->org_name ?? 'Unbekannt'));
        $reportId = trim((string) ($xml->report_metadata->report_id ?? uniqid('dmarc-')));
        $beginTs = (int) ($xml->report_metadata->date_range->begin ?? time());
        $endTs = (int) ($xml->report_metadata->date_range->end ?? time());

        $total = 0;
        $spfPass = 0;
        $dkimPass = 0;
        $failed = 0;
        $sources = [];

        foreach ($xml->record as $rec) {
            $ip = trim((string) ($rec->row->source_ip ?? ''));
            $count = max(1, (int) ($rec->row->count ?? 1));
            $spfRes = strtolower(trim((string) ($rec->row->policy_evaluated->spf ?? 'fail')));
            $dkimRes = strtolower(trim((string) ($rec->row->policy_evaluated->dkim ?? 'fail')));
            $disp = strtolower(trim((string) ($rec->row->policy_evaluated->disposition ?? 'none')));

            $total += $count;
            if ($spfRes === 'pass') {
                $spfPass += $count;
            }
            if ($dkimRes === 'pass') {
                $dkimPass += $count;
            }
            if ($spfRes !== 'pass' && $dkimRes !== 'pass') {
                $failed += $count;
            }

            $sources[] = [
                'ip' => $ip,
                'count' => $count,
                'spf' => $spfRes,
                'dkim' => $dkimRes,
                'disposition' => $disp,
            ];
        }

        $domain = strtolower(trim((string) $this->record->domain));
        DB::table('rivo_dmarc_reports')->insert([
            'sys_userid' => (int) (auth()->id() ?? 1),
            'sys_groupid' => (int) ($this->record->sys_groupid ?: 1),
            'domain' => $domain,
            'org_name' => $orgName,
            'report_id' => $reportId,
            'date_begin' => date('Y-m-d H:i:s', $beginTs),
            'date_end' => date('Y-m-d H:i:s', $endTs),
            'total_messages' => $total,
            'spf_passed' => $spfPass,
            'dkim_passed' => $dkimPass,
            'dmarc_failed' => $failed,
            'sources_json' => json_encode($sources),
            'created_at' => now(),
        ]);

        $this->rawXml = '';
        $this->loadReports();

        Notification::make()
            ->title("DMARC-Report von {$orgName} ausgewertet ({$total} Mails)")
            ->success()
            ->send();
    }

    public function render()
    {
        return view('livewire.mail-domain-dmarc-reports-manager');
    }
}
