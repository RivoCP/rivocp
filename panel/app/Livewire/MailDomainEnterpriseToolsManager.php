<?php

namespace App\Livewire;

use App\Models\MailDomain;
use App\Models\MailForwarding;
use App\Models\MailUser;
use App\Services\DatalogService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;

class MailDomainEnterpriseToolsManager extends Component
{
    public MailDomain $record;

    public string $activeTool = 'app_passwords';

    // App Passwords
    public string $appPwEmail = '';

    public string $appPwLabel = '';

    public string $appPwScopes = 'imap,smtp,webmail';

    public ?string $generatedAppPassword = null;

    // Temp Aliases
    public string $tempLocalPart = '';

    public string $tempDestination = '';

    public string $tempTtl = '24h';

    public string $tempNote = '';

    // IMAP Sync
    public string $syncTargetEmail = '';

    public string $syncSourceHost = '';

    public int $syncSourcePort = 993;

    public string $syncSourceSsl = 'ssl';

    public string $syncSourceUser = '';

    public string $syncSourcePass = '';

    public string $syncInterval = 'once';

    public function mount(MailDomain $record): void
    {
        $this->record = $record;
        $firstMailbox = MailUser::query()
            ->where('email', 'like', '%@' . $record->domain)
            ->orderBy('email')
            ->value('email');
        if ($firstMailbox) {
            $this->appPwEmail = (string) $firstMailbox;
            $this->tempDestination = (string) $firstMailbox;
            $this->syncTargetEmail = (string) $firstMailbox;
        }
    }

    private function authorizeDomain(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        if ($user->typ !== 'admin' && (int) $this->record->sys_groupid !== (int) $user->default_group) {
            abort(403);
        }
    }

    public function createAppPassword(): void
    {
        $this->authorizeDomain();
        $email = strtolower(trim($this->appPwEmail));
        $label = trim($this->appPwLabel);

        if ($email === '' || ! str_ends_with($email, '@' . strtolower((string) $this->record->domain))) {
            Notification::make()->title('Bitte ein gültiges Postfach dieser Domain wählen')->danger()->send();

            return;
        }
        if ($label === '') {
            Notification::make()->title('Bitte eine Bezeichnung angeben (z. B. iPhone Mail)')->danger()->send();

            return;
        }

        $plain = implode('-', [
            Str::lower(Str::random(4)),
            Str::lower(Str::random(4)),
            Str::lower(Str::random(4)),
            Str::lower(Str::random(4)),
        ]);
        $hash = password_hash($plain, PASSWORD_BCRYPT);
        $mailbox = MailUser::query()->where('email', $email)->first();

        $id = (int) DB::table('rivo_mail_app_passwords')->insertGetId([
            'server_id' => (int) ($this->record->server_id ?: 1),
            'mail_domain_id' => (int) $this->record->domain_id,
            'mailuser_id' => (int) ($mailbox?->mailuser_id ?? 0),
            'email' => $email,
            'label' => mb_substr($label, 0, 120),
            'password_hash' => $hash,
            'scopes' => $this->appPwScopes ?: 'imap,smtp,webmail',
            'active' => 'y',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(DatalogService::class)->record(
            table: 'rivo_mail_app_passwords',
            action: 'i',
            primaryField: 'id',
            primaryId: $id,
            oldRecord: [],
            newRecord: ['id' => $id, 'email' => $email, 'password_hash' => $hash, 'scopes' => $this->appPwScopes],
            serverId: (int) ($this->record->server_id ?: 1),
        );

        $this->generatedAppPassword = $plain;
        $this->appPwLabel = '';
        Notification::make()->title('App-Passwort erstellt')->body('Bitte jetzt kopieren — es wird aus Sicherheitsgründen nur einmal angezeigt.')->success()->send();
    }

    public function revokeAppPassword(int $id): void
    {
        $this->authorizeDomain();
        $row = DB::table('rivo_mail_app_passwords')
            ->where('id', $id)
            ->where('mail_domain_id', (int) $this->record->domain_id)
            ->first();
        if (! $row) {
            return;
        }
        DB::table('rivo_mail_app_passwords')->where('id', $id)->delete();
        app(DatalogService::class)->record(
            table: 'rivo_mail_app_passwords',
            action: 'd',
            primaryField: 'id',
            primaryId: $id,
            oldRecord: ['id' => $id, 'email' => $row->email],
            newRecord: [],
            serverId: (int) ($this->record->server_id ?: 1),
        );
        Notification::make()->title('App-Passwort widerrufen')->info()->send();
    }

    public function createTempAlias(): void
    {
        $this->authorizeDomain();
        $dest = strtolower(trim($this->tempDestination));
        if ($dest === '' || ! filter_var($dest, FILTER_VALIDATE_EMAIL)) {
            Notification::make()->title('Bitte eine gültige Ziel-E-Mail wählen')->danger()->send();

            return;
        }

        $local = preg_replace('/[^a-z0-9._-]/', '', strtolower(trim($this->tempLocalPart)));
        if ($local === '') {
            $local = 'temp-' . Str::lower(Str::random(6));
        }
        $aliasEmail = $local . '@' . strtolower((string) $this->record->domain);

        if (DB::table('rivo_mail_temp_aliases')->where('alias_email', $aliasEmail)->exists()) {
            Notification::make()->title("Alias {$aliasEmail} existiert bereits")->warning()->send();

            return;
        }

        $expiresAt = match ($this->tempTtl) {
            '1h' => now()->addHour(),
            '7d' => now()->addDays(7),
            '30d' => now()->addDays(30),
            default => now()->addHours(24),
        };

        $id = (int) DB::table('rivo_mail_temp_aliases')->insertGetId([
            'server_id' => (int) ($this->record->server_id ?: 1),
            'mail_domain_id' => (int) $this->record->domain_id,
            'alias_email' => $aliasEmail,
            'destination_email' => $dest,
            'note' => mb_substr(trim($this->tempNote), 0, 191),
            'expires_at' => $expiresAt,
            'active' => 'y',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Also register in mail_forwarding so Postfix immediately routes it
        if (Schema::hasTable('mail_forwarding') && ! MailForwarding::query()->where('source', $aliasEmail)->exists()) {
            MailForwarding::query()->create([
                'sys_userid' => (int) ($this->record->sys_userid ?: 1),
                'sys_groupid' => (int) ($this->record->sys_groupid ?: 1),
                'sys_perm_user' => 'riud',
                'sys_perm_group' => 'riud',
                'sys_perm_other' => '',
                'server_id' => (int) ($this->record->server_id ?: 1),
                'source' => $aliasEmail,
                'destination' => $dest,
                'type' => 'alias',
                'active' => 'y',
                'allow_send_as' => 'n',
            ]);
        }

        app(DatalogService::class)->record(
            table: 'rivo_mail_temp_aliases',
            action: 'i',
            primaryField: 'id',
            primaryId: $id,
            oldRecord: [],
            newRecord: ['id' => $id, 'alias_email' => $aliasEmail, 'destination_email' => $dest, 'expires_at' => $expiresAt->toIso8601String()],
            serverId: (int) ($this->record->server_id ?: 1),
        );

        $this->tempLocalPart = '';
        $this->tempNote = '';
        Notification::make()->title("Temporärer Alias {$aliasEmail} erstellt")->body("Leitet bis {$expiresAt->format('d.m.Y H:i')} an {$dest} weiter.")->success()->send();
    }

    public function deleteTempAlias(int $id): void
    {
        $this->authorizeDomain();
        $row = DB::table('rivo_mail_temp_aliases')
            ->where('id', $id)
            ->where('mail_domain_id', (int) $this->record->domain_id)
            ->first();
        if (! $row) {
            return;
        }
        DB::table('rivo_mail_temp_aliases')->where('id', $id)->delete();
        if (Schema::hasTable('mail_forwarding')) {
            MailForwarding::query()->where('source', $row->alias_email)->delete();
        }
        app(DatalogService::class)->record(
            table: 'rivo_mail_temp_aliases',
            action: 'd',
            primaryField: 'id',
            primaryId: $id,
            oldRecord: ['id' => $id, 'alias_email' => $row->alias_email],
            newRecord: [],
            serverId: (int) ($this->record->server_id ?: 1),
        );
        Notification::make()->title("Alias {$row->alias_email} entfernt")->info()->send();
    }

    public function quarantineAction(int $id, string $action): void
    {
        $this->authorizeDomain();
        if (! in_array($action, ['release', 'delete'], true)) {
            return;
        }
        $row = DB::table('rivo_mail_quarantine')
            ->where('id', $id)
            ->where('mail_domain_id', (int) $this->record->domain_id)
            ->first();
        if (! $row) {
            return;
        }

        $newStatus = $action === 'release' ? 'released' : 'deleted';
        DB::table('rivo_mail_quarantine')->where('id', $id)->update([
            'status' => $newStatus,
            'updated_at' => now(),
        ]);

        app(DatalogService::class)->record(
            table: 'rivo_server_operations',
            action: 'i',
            primaryField: 'id',
            primaryId: $id,
            oldRecord: [],
            newRecord: [
                'operation' => $action === 'release' ? 'mail_quarantine_release' : 'mail_quarantine_delete',
                'quarantine_id' => $id,
                'queue_id' => (string) ($row->queue_id ?? ''),
                'file_path' => (string) ($row->file_path ?? ''),
                'recipient' => (string) $row->recipient,
            ],
            serverId: (int) ($this->record->server_id ?: 1),
        );

        Notification::make()
            ->title($action === 'release' ? 'E-Mail freigegeben & als Ham angelernt' : 'Quarantäne-Nachricht gelöscht')
            ->success()
            ->send();
    }

    public function createSyncJob(): void
    {
        $this->authorizeDomain();
        $target = strtolower(trim($this->syncTargetEmail));
        $host = trim($this->syncSourceHost);
        $user = trim($this->syncSourceUser);
        $pass = $this->syncSourcePass;

        if ($target === '' || ! str_ends_with($target, '@' . strtolower((string) $this->record->domain))) {
            Notification::make()->title('Bitte ein Ziel-Postfach dieser Domain wählen')->danger()->send();

            return;
        }
        if ($host === '' || ! preg_match('/^[a-zA-Z0-9._-]+$/', $host) || $user === '' || $pass === '') {
            Notification::make()->title('Quell-Host, Benutzername und Passwort sind erforderlich')->danger()->send();

            return;
        }

        $id = (int) DB::table('rivo_mail_sync_jobs')->insertGetId([
            'server_id' => (int) ($this->record->server_id ?: 1),
            'mail_domain_id' => (int) $this->record->domain_id,
            'target_email' => $target,
            'source_host' => $host,
            'source_port' => max(1, min(65535, $this->syncSourcePort)),
            'source_ssl' => in_array($this->syncSourceSsl, ['ssl', 'tls', 'none'], true) ? $this->syncSourceSsl : 'ssl',
            'source_user' => $user,
            'source_pass_encrypted' => Crypt::encryptString($pass),
            'sync_interval' => in_array($this->syncInterval, ['once', 'hourly', 'daily'], true) ? $this->syncInterval : 'once',
            'status' => 'queued',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(DatalogService::class)->record(
            table: 'rivo_mail_sync_jobs',
            action: 'i',
            primaryField: 'id',
            primaryId: $id,
            oldRecord: [],
            newRecord: [
                'id' => $id,
                'target_email' => $target,
                'source_host' => $host,
                'source_port' => $this->syncSourcePort,
                'source_ssl' => $this->syncSourceSsl,
                'source_user' => $user,
                'sync_interval' => $this->syncInterval,
            ],
            serverId: (int) ($this->record->server_id ?: 1),
        );

        $this->syncSourcePass = '';
        Notification::make()->title("IMAP-Sync nach {$target} eingereiht")->body('rivocpd startet die Synchronisation im Hintergrund.')->success()->send();
    }

    public function deleteSyncJob(int $id): void
    {
        $this->authorizeDomain();
        DB::table('rivo_mail_sync_jobs')
            ->where('id', $id)
            ->where('mail_domain_id', (int) $this->record->domain_id)
            ->delete();
        Notification::make()->title('IMAP-Sync-Job entfernt')->info()->send();
    }

    public function render()
    {
        $dom = (string) $this->record->domain;
        $mailboxes = MailUser::query()
            ->where('email', 'like', '%@' . $dom)
            ->orderBy('email')
            ->pluck('email')
            ->all();

        $appPasswords = Schema::hasTable('rivo_mail_app_passwords') && Schema::hasColumn('rivo_mail_app_passwords', 'mail_domain_id')
            ? DB::table('rivo_mail_app_passwords')->where('mail_domain_id', (int) $this->record->domain_id)->orderByDesc('id')->get()
            : collect();

        $tempAliases = Schema::hasTable('rivo_mail_temp_aliases')
            ? DB::table('rivo_mail_temp_aliases')->where('mail_domain_id', (int) $this->record->domain_id)->orderByDesc('id')->get()
            : collect();

        $quarantine = Schema::hasTable('rivo_mail_quarantine')
            ? DB::table('rivo_mail_quarantine')
                ->where('mail_domain_id', (int) $this->record->domain_id)
                ->where('status', 'quarantined')
                ->orderByDesc('id')
                ->limit(50)
                ->get()
            : collect();

        $syncJobs = Schema::hasTable('rivo_mail_sync_jobs')
            ? DB::table('rivo_mail_sync_jobs')->where('mail_domain_id', (int) $this->record->domain_id)->orderByDesc('id')->get()
            : collect();

        $imapsyncInstalled = is_executable('/usr/bin/imapsync') || is_executable('/usr/local/bin/imapsync');

        return view('livewire.mail-domain-enterprise-tools-manager', [
            'mailboxes' => $mailboxes,
            'appPasswords' => $appPasswords,
            'tempAliases' => $tempAliases,
            'quarantine' => $quarantine,
            'syncJobs' => $syncJobs,
            'imapsyncInstalled' => $imapsyncInstalled,
        ]);
    }
}
