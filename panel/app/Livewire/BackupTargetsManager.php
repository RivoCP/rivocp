<?php

namespace App\Livewire;

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class BackupTargetsManager extends Component
{
    public string $name = '';

    public string $driver = 'local';

    public string $endpoint = '';

    public string $bucket_or_path = '/var/backup/rivocp';

    public string $region = 'auto';

    public string $access_key = '';

    public string $secret_key = '';

    public int $retention_days = 14;

    /** @var array<int, array<string, mixed>> */
    public array $targets = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function mount(): void
    {
        $this->reload();
    }

    public function reload(): void
    {
        $this->targets = [];
        if (! Schema::hasTable('rivo_backup_targets')) {
            return;
        }

        foreach (DB::table('rivo_backup_targets')->orderByDesc('id')->get() as $row) {
            $this->targets[] = [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'driver' => (string) $row->driver,
                'endpoint' => (string) $row->endpoint,
                'bucket_or_path' => (string) $row->bucket_or_path,
                'retention_days' => (int) $row->retention_days,
                'last_test_status' => (string) ($row->last_test_status ?: 'untested'),
            ];
        }
    }

    public function addTarget(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:128'],
            'driver' => ['required', 'in:local,s3,r2,sftp'],
            'bucket_or_path' => ['required', 'string', 'max:255'],
            'retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
        ]);

        if (! Schema::hasTable('rivo_backup_targets')) {
            Notification::make()->title('Migration 0018 fehlt')->danger()->send();

            return;
        }

        DB::table('rivo_backup_targets')->insert([
            'name' => trim($this->name),
            'driver' => $this->driver,
            'endpoint' => trim($this->endpoint),
            'bucket_or_path' => trim($this->bucket_or_path),
            'region' => trim($this->region) ?: 'auto',
            'access_key_encrypted' => trim($this->access_key) !== '' ? Crypt::encryptString(trim($this->access_key)) : null,
            'secret_key_encrypted' => trim($this->secret_key) !== '' ? Crypt::encryptString(trim($this->secret_key)) : null,
            'retention_days' => $this->retention_days,
            'active' => 'y',
            'last_test_status' => $this->driver === 'local' && is_dir(trim($this->bucket_or_path)) ? 'ok' : 'untested',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->name = '';
        $this->access_key = '';
        $this->secret_key = '';
        $this->reload();

        Notification::make()->title('Backup-Speicherziel gespeichert')->success()->send();
    }

    public function testTarget(int $id): void
    {
        $row = DB::table('rivo_backup_targets')->where('id', $id)->first();
        if (! $row) {
            return;
        }

        $ok = false;
        if ($row->driver === 'local') {
            $ok = is_dir((string) $row->bucket_or_path) || @mkdir((string) $row->bucket_or_path, 0750, true);
        } else {
            $parts = parse_url((string) $row->endpoint);
            $host = (string) ($parts['host'] ?? '');
            $port = (int) ($parts['port'] ?? ($row->driver === 'sftp' ? 22 : 443));
            if ($host !== '') {
                $fp = @fsockopen($host, $port, $errno, $errstr, 5);
                if ($fp) {
                    fclose($fp);
                    $ok = true;
                }
            }
        }

        DB::table('rivo_backup_targets')->where('id', $id)->update([
            'last_tested_at' => now(),
            'last_test_status' => $ok ? 'ok' : 'failed',
            'updated_at' => now(),
        ]);

        $this->reload();
        if ($ok) {
            Notification::make()->title("Speicherziel „{$row->name}“ erreichbar")->success()->send();
        } else {
            Notification::make()->title("Speicherziel „{$row->name}“ nicht erreichbar")->danger()->send();
        }
    }

    public function deleteTarget(int $id): void
    {
        DB::table('rivo_backup_targets')->where('id', $id)->delete();
        $this->reload();
        Notification::make()->title('Backup-Speicherziel gelöscht')->warning()->send();
    }

    public function render()
    {
        return view('livewire.backup-targets-manager');
    }
}
