<?php

namespace App\Livewire;

use App\Models\MailDomain;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class MailDomainArchiveManager extends Component
{
    public MailDomain $record;

    public bool $active = false;

    public string $mode = 'readonly_mailbox';

    public string $direction = 'both';

    public string $target_address = '';

    public int $retention_years = 10;

    public bool $worm_readonly = true;

    public bool $sha256_seal = true;

    public function mount(): void
    {
        $domain = strtolower(trim((string) ($this->record->domain ?? '')));
        $this->target_address = 'archiv@' . $domain;

        if (! Schema::hasTable('rivo_mail_archive_policies')) {
            return;
        }

        $row = DB::table('rivo_mail_archive_policies')
            ->where('domain_id', (int) $this->record->domain_id)
            ->first();

        if ($row) {
            $this->active = ($row->active ?? 'n') === 'y';
            $this->mode = (string) ($row->mode ?: 'readonly_mailbox');
            $this->direction = (string) ($row->direction ?: 'both');
            $this->target_address = (string) ($row->target_address ?: ('archiv@' . $domain));
            $this->retention_years = (int) ($row->retention_years ?: 10);
            $this->worm_readonly = (bool) ($row->worm_readonly ?? true);
            $this->sha256_seal = (bool) ($row->sha256_seal ?? true);
        }
    }

    public function save(): void
    {
        $this->validate([
            'mode' => ['required', 'in:readonly_mailbox,external_journal'],
            'direction' => ['required', 'in:both,inbound,outbound'],
            'target_address' => ['required', 'email', 'max:255'],
            'retention_years' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        if (! Schema::hasTable('rivo_mail_archive_policies')) {
            Notification::make()
                ->title('Tabelle rivo_mail_archive_policies fehlt (Migration 0015 ausführen)')
                ->danger()
                ->send();

            return;
        }

        $domain = strtolower(trim((string) $this->record->domain));
        $payload = [
            'sys_userid' => (int) (auth()->id() ?? 1),
            'sys_groupid' => (int) ($this->record->sys_groupid ?: 1),
            'server_id' => (int) ($this->record->server_id ?: 1),
            'domain_id' => (int) $this->record->domain_id,
            'domain' => $domain,
            'active' => $this->active ? 'y' : 'n',
            'mode' => $this->mode,
            'direction' => $this->direction,
            'target_address' => strtolower(trim($this->target_address)),
            'retention_years' => $this->retention_years,
            'worm_readonly' => $this->worm_readonly ? 1 : 0,
            'sha256_seal' => $this->sha256_seal ? 1 : 0,
            'updated_at' => now(),
        ];

        DB::table('rivo_mail_archive_policies')->updateOrInsert(
            ['domain_id' => (int) $this->record->domain_id],
            array_merge($payload, ['created_at' => now()])
        );

        if (Schema::hasTable('rivo_server_operations')) {
            DB::table('rivo_server_operations')->insert([
                'server_id' => (int) ($this->record->server_id ?: 1),
                'operation' => 'mail_archive_sync',
                'status' => 'pending',
                'payload_json' => json_encode([
                    'domain' => $domain,
                    'active' => $this->active,
                    'mode' => $this->mode,
                    'direction' => $this->direction,
                    'target_address' => strtolower(trim($this->target_address)),
                    'retention_years' => $this->retention_years,
                    'worm_readonly' => $this->worm_readonly,
                    'sha256_seal' => $this->sha256_seal,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Notification::make()
            ->title($this->active
                ? "E-Mail-Archivierung für {$domain} aktiviert & synchronisiert"
                : "E-Mail-Archivierung für {$domain} deaktiviert")
            ->success()
            ->send();
    }

    public function render()
    {
        return view('livewire.mail-domain-archive-manager');
    }
}
