<?php

namespace App\Livewire;

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use RivoCP\Notifications\Services\AlertDispatcher;

class NotificationChannelsManager extends Component
{
    public string $name = '';

    public string $driver = 'webhook';

    public string $target = '';

    /** @var array<int, string> */
    public array $events = ['ssl_expiry', 'disk_high', 'backup_failed', 'security_audit', 'job_failed'];

    /** @var array<int, array<string, mixed>> */
    public array $channels = [];

    /** @var array<int, array<string, mixed>> */
    public array $logs = [];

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
        $this->channels = [];
        $this->logs = [];

        if (Schema::hasTable('rivo_notification_channels')) {
            foreach (DB::table('rivo_notification_channels')->orderByDesc('id')->get() as $row) {
                $this->channels[] = [
                    'id' => (int) $row->id,
                    'name' => (string) $row->name,
                    'driver' => (string) $row->driver,
                    'events' => json_decode((string) ($row->events_json ?: '[]'), true) ?: [],
                    'active' => ($row->active ?? 'y') === 'y',
                    'last_sent_at' => (string) ($row->last_sent_at ?: '—'),
                ];
            }
        }

        if (Schema::hasTable('rivo_notification_logs')) {
            foreach (DB::table('rivo_notification_logs')->orderByDesc('id')->limit(15)->get() as $l) {
                $this->logs[] = [
                    'event_type' => (string) $l->event_type,
                    'severity' => (string) $l->severity,
                    'subject' => (string) $l->subject,
                    'status' => (string) $l->status,
                    'error' => (string) ($l->error_message ?? ''),
                    'created_at' => (string) $l->created_at,
                ];
            }
        }
    }

    public function addChannel(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:128'],
            'driver' => ['required', 'in:email,webhook,discord,telegram,gotify'],
            'target' => ['required', 'string', 'max:512'],
        ]);

        if (! Schema::hasTable('rivo_notification_channels')) {
            Notification::make()->title('Migration 0018 fehlt')->danger()->send();

            return;
        }

        if ($this->driver !== 'email' && ! app(AlertDispatcher::class)->isSafeHttpsUrl(trim($this->target))) {
            Notification::make()->title('Nur sichere HTTPS-URLs ohne lokale/private IPs erlaubt')->danger()->send();

            return;
        }

        DB::table('rivo_notification_channels')->insert([
            'name' => trim($this->name),
            'driver' => $this->driver,
            'target_encrypted' => Crypt::encryptString(trim($this->target)),
            'events_json' => json_encode(array_values($this->events)),
            'active' => 'y',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->name = '';
        $this->target = '';
        $this->reload();

        Notification::make()->title('Benachrichtigungskanal hinzugefügt')->success()->send();
    }

    public function sendTest(int $id): void
    {
        $ch = DB::table('rivo_notification_channels')->where('id', $id)->first();
        if (! $ch) {
            return;
        }

        $res = app(AlertDispatcher::class)->sendToChannel(
            $ch,
            'test_alert',
            'info',
            'Test-Benachrichtigung von RivoCP',
            'Dieser Test bestätigt, dass der RivoCP Alert-Kanal „' . $ch->name . '“ korrekt erreichbar ist.'
        );

        $this->reload();
        if ($res['ok']) {
            Notification::make()->title("Test-Alert über „{$ch->name}“ gesendet")->success()->send();
        } else {
            Notification::make()->title('Test-Alert fehlgeschlagen')->body($res['error'])->danger()->send();
        }
    }

    public function deleteChannel(int $id): void
    {
        DB::table('rivo_notification_channels')->where('id', $id)->delete();
        $this->reload();
        Notification::make()->title('Kanal gelöscht')->warning()->send();
    }

    public function render()
    {
        return view('livewire.notification-channels-manager');
    }
}
