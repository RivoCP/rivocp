<?php

namespace App\Livewire;

use App\Models\WebDomain;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class WebsiteBackupsManager extends Component
{
    public WebDomain $record;

    public function triggerBackup(): void
    {
        if (! Schema::hasTable('sys_remoteaction')) {
            Notification::make()
                ->title('Backup-Warteschlange nicht verfügbar')
                ->danger()
                ->send();

            return;
        }

        DB::table('sys_remoteaction')->insert([
            'server_id' => (int) ($this->record->server_id ?: 1),
            'tstamp' => time(),
            'action_type' => 'backup_web_files',
            'action_param' => (string) $this->record->domain_id,
            'action_state' => 'pending',
            'response' => '',
        ]);

        if (Schema::hasTable('sys_datalog')) {
            DB::table('sys_datalog')->insert([
                'server_id' => (int) ($this->record->server_id ?: 1),
                'dbtable' => 'web_backup',
                'dbidx' => 'domain_id:' . $this->record->domain_id,
                'action' => 'i',
                'tstamp' => time(),
                'user' => (string) (auth()->user()?->username ?? 'admin'),
                'data' => serialize(['old' => [], 'new' => [
                    'parent_domain_id' => (int) $this->record->domain_id,
                    'domain' => (string) $this->record->domain,
                    'backup_type' => 'web',
                    'backup_mode' => 'userzip',
                ]]),
                'status' => 'pending',
                'error' => '',
            ]);
        }

        Notification::make()
            ->title("Sofort-Backup für {$this->record->domain} gestartet")
            ->body('Der Backup-Auftrag wurde an rivocpd übergeben und erscheint nach Abschluss in der Liste.')
            ->success()
            ->send();
    }

    public function restoreBackup(int $backupId): void
    {
        if (! Schema::hasTable('web_backup') || ! Schema::hasTable('sys_remoteaction')) {
            return;
        }

        $backup = DB::table('web_backup')
            ->where('backup_id', $backupId)
            ->where('parent_domain_id', (int) $this->record->domain_id)
            ->first();

        if (! $backup) {
            Notification::make()->title('Backup nicht gefunden')->danger()->send();

            return;
        }

        DB::table('sys_remoteaction')->insert([
            'server_id' => (int) ($this->record->server_id ?: 1),
            'tstamp' => time(),
            'action_type' => 'backup_restore_web',
            'action_param' => (string) $backupId,
            'action_state' => 'pending',
            'response' => '',
        ]);

        Notification::make()
            ->title("Restore für Backup #{$backupId} eingereiht")
            ->body('rivocpd stellt die Website-Dateien aus dem gewählten Snapshot wieder her.')
            ->warning()
            ->send();
    }

    public function render()
    {
        $backups = Schema::hasTable('web_backup')
            ? DB::table('web_backup')
                ->where('parent_domain_id', (int) $this->record->domain_id)
                ->orderByDesc('tstamp')
                ->limit(25)
                ->get()
            : collect();

        return view('livewire.website-backups-manager', [
            'backups' => $backups,
        ]);
    }
}
