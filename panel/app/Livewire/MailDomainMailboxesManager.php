<?php

namespace App\Livewire;

use App\Models\MailDomain;
use App\Models\MailUser;
use App\Models\Server;
use App\Services\DatalogService;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use RivoCP\Mail\Models\MailAppPassword;

class MailDomainMailboxesManager extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public MailDomain $record;

    public function table(Table $table): Table
    {
        $domain = strtolower(trim((string) ($this->record->domain ?? '')));

        return $table
            ->query(fn (): Builder => MailUser::query()
                ->where('email', 'like', '%@' . $domain)
                ->orderBy('email'))
            ->columns([
                TextColumn::make('email')
                    ->label('E-Mail')
                    ->weight('semibold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Name')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('quota')
                    ->label(RivoLang::label('Speicher', 'Quota'))
                    ->html()
                    ->formatStateUsing(function ($state, MailUser $record): HtmlString {
                        $quotaBytes = (int) $state;
                        $usedBytes = $this->readMaildirUsedBytes((string) ($record->maildir ?? ''));
                        $usedMb = round($usedBytes / 1048576, 1);

                        if ($quotaBytes <= 0) {
                            return new HtmlString(
                                '<span class="text-xs text-gray-600 dark:text-gray-300">'
                                . e($usedMb . ' MB / ' . RivoLang::label('Unbegrenzt', 'Unlimited'))
                                . '</span>'
                            );
                        }

                        $quotaMb = max(1, (int) round($quotaBytes / 1048576));
                        $pct = min(100, (int) round(($usedBytes / $quotaBytes) * 100));
                        $barColor = $pct >= 95 ? '#ef4444' : ($pct >= 80 ? '#f59e0b' : '#10b981');

                        return new HtmlString(
                            '<div style="min-width:120px;">'
                            . '<div style="display:flex;justify-content:space-between;font-size:11px;margin-bottom:3px;">'
                            . '<span>' . e($usedMb . ' / ' . $quotaMb . ' MB') . '</span>'
                            . '<span style="font-weight:600;color:' . $barColor . ';">' . $pct . '%</span>'
                            . '</div>'
                            . '<div style="height:5px;width:100%;border-radius:999px;background:rgba(148,163,184,0.25);overflow:hidden;">'
                            . '<div style="height:100%;width:' . $pct . '%;background:' . $barColor . ';border-radius:999px;"></div>'
                            . '</div>'
                            . '</div>'
                        );
                    })
                    ->sortable(),
                IconColumn::make('autoresponder')
                    ->label(RivoLang::label('Abwesenheit', 'Autoresponder'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => ($record?->autoresponder ?? 'n') === 'y'),
                IconColumn::make('postfix')
                    ->label(RivoLang::label('Aktiv', 'Active'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => ($record?->postfix ?? 'y') === 'y'),
            ])
            ->headerActions([
                Action::make('mail_client_setup')
                    ->label(RivoLang::label('Mail-Client Einrichtung', 'Mail Client Setup'))
                    ->icon(Heroicon::OutlinedDevicePhoneMobile)
                    ->color('gray')
                    ->modalHeading(RivoLang::label("Mail-Client Einrichtung — {$domain}", "Mail Client Setup — {$domain}"))
                    ->modalSubmitAction(false)
                    ->form(function () use ($domain): array {
                        $mailHost = (string) (Server::query()->where('mail_server', 1)->orderBy('server_id')->value('server_name') ?: "mail.{$domain}");
                        $appleUrl = route('rivocp.mail.apple-profile', ['domain' => $domain]);

                        return [
                            Placeholder::make('client_settings')
                                ->label('')
                                ->content(new HtmlString(
                                    '<div class="space-y-3 text-sm">'
                                    . '<div class="grid grid-cols-2 gap-3 rounded-lg border border-gray-200 dark:border-white/10 p-3">'
                                    . '<div><strong>IMAP (SSL/TLS)</strong><br><code class="font-mono text-xs">' . e($mailHost) . ':993</code></div>'
                                    . '<div><strong>SMTP (SSL / STARTTLS)</strong><br><code class="font-mono text-xs">' . e($mailHost) . ':465 / 587</code></div>'
                                    . '</div>'
                                    . '<p class="text-xs text-gray-500">Moderne E-Mail-Clients erkennen diese Einstellungen automatisch über <code>/.well-known/autoconfig/mail/config-v1.1.xml</code> und <code>/autodiscover/autodiscover.xml</code>.</p>'
                                    . '<a href="' . e($appleUrl) . '" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-500">'
                                    . '<i class="fa-brands fa-apple"></i> Apple iOS / macOS Profil (.mobileconfig) laden'
                                    . '</a>'
                                    . '</div>'
                                )),
                        ];
                    }),
                CreateAction::make('create_mailbox')
                    ->label(RivoLang::label('Postfach anlegen', 'Add Mailbox'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->form($this->mailboxFormSchema($domain, isCreate: true))
                    ->mutateFormDataUsing(function (array $data) use ($domain): array {
                        $local = strtolower(trim((string) ($data['local_part'] ?? '')));
                        $email = str_contains($local, '@') ? $local : ($local . '@' . $domain);
                        $quotaMb = (int) ($data['quota_mb'] ?? 0);
                        $plain = (string) ($data['password_plain'] ?? '');

                        return [
                            'server_id' => (int) ($this->record->server_id ?: 1),
                            'email' => $email,
                            'login' => $email,
                            'name' => (string) ($data['name'] ?? ''),
                            'password' => $plain !== '' ? Hash::make($plain) : '',
                            'quota' => $quotaMb > 0 ? ($quotaMb * 1048576) : 0,
                            'maildir' => "/var/vmail/{$domain}/" . explode('@', $email)[0],
                            'homedir' => '/var/vmail',
                            'uid' => 5000,
                            'gid' => 5000,
                            'cc' => trim((string) ($data['cc'] ?? '')),
                            'sender_cc' => trim((string) ($data['sender_cc'] ?? '')),
                            'postfix' => ! empty($data['is_active']) ? 'y' : 'n',
                            'access' => ! empty($data['is_active']) ? 'y' : 'n',
                            'autoresponder' => ! empty($data['autoresponder']) ? 'y' : 'n',
                            'autoresponder_subject' => (string) ($data['autoresponder_subject'] ?? 'Out of office reply'),
                        ];
                    }),
            ])
            ->recordActions([
                Action::make('open_webmail')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->iconButton()
                    ->color('success')
                    ->tooltip(RivoLang::label('Webmail öffnen (SSO)', 'Open Webmail (SSO)'))
                    ->url(fn (MailUser $record): string => $this->resolveWebmailUrl($record))
                    ->openUrlInNewTab(),
                Action::make('autoresponder_modal')
                    ->icon(Heroicon::OutlinedClock)
                    ->iconButton()
                    ->color(fn (MailUser $record): string => ($record->autoresponder ?? 'n') === 'y' ? 'warning' : 'gray')
                    ->tooltip(RivoLang::label('Abwesenheitsnotiz (Urlaub)', 'Autoresponder (Out of Office)'))
                    ->modalHeading(fn (MailUser $record): string => RivoLang::label("Abwesenheitsnotiz — {$record->email}", "Autoresponder — {$record->email}"))
                    ->fillForm(fn (MailUser $record): array => [
                        'autoresponder' => ($record->autoresponder ?? 'n') === 'y',
                        'autoresponder_subject' => (string) ($record->autoresponder_subject ?: 'Abwesenheitsnotiz'),
                        'autoresponder_text' => (string) ($record->autoresponder_text ?? ''),
                        'autoresponder_start_date' => $record->autoresponder_start_date,
                        'autoresponder_end_date' => $record->autoresponder_end_date,
                    ])
                    ->form([
                        Toggle::make('autoresponder')
                            ->label(RivoLang::label('Abwesenheitsnotiz aktivieren', 'Enable Autoresponder')),
                        DateTimePicker::make('autoresponder_start_date')
                            ->label(RivoLang::label('Startdatum (optional)', 'Start Date (optional)')),
                        DateTimePicker::make('autoresponder_end_date')
                            ->label(RivoLang::label('Enddatum (optional)', 'End Date (optional)')),
                        TextInput::make('autoresponder_subject')
                            ->label(RivoLang::label('Betreff', 'Subject'))
                            ->required()
                            ->maxLength(255),
                        Textarea::make('autoresponder_text')
                            ->label(RivoLang::label('Nachricht', 'Message'))
                            ->rows(5)
                            ->placeholder('Vielen Dank für Ihre Nachricht. Ich bin derzeit nicht im Büro und melde mich ab ... zurück.'),
                    ])
                    ->action(function (MailUser $record, array $data): void {
                        $record->update([
                            'autoresponder' => ! empty($data['autoresponder']) ? 'y' : 'n',
                            'autoresponder_subject' => (string) ($data['autoresponder_subject'] ?? 'Abwesenheitsnotiz'),
                            'autoresponder_text' => (string) ($data['autoresponder_text'] ?? ''),
                            'autoresponder_start_date' => $data['autoresponder_start_date'] ?: null,
                            'autoresponder_end_date' => $data['autoresponder_end_date'] ?: null,
                        ]);
                        Notification::make()
                            ->title(RivoLang::label('Abwesenheitsnotiz gespeichert', 'Autoresponder saved'))
                            ->success()
                            ->send();
                    }),
                Action::make('sieve_filters')
                    ->icon(Heroicon::OutlinedFunnel)
                    ->iconButton()
                    ->color('gray')
                    ->tooltip(RivoLang::label('Sieve-Filterregeln', 'Sieve Filter Rules'))
                    ->modalHeading(fn (MailUser $record): string => RivoLang::label("Sieve-Filterregeln — {$record->email}", "Sieve Filter Rules — {$record->email}"))
                    ->fillForm(fn (MailUser $record): array => [
                        'rules' => $this->parseSieveRules((string) ($record->custom_mailfilter ?? '')),
                    ])
                    ->form([
                        Repeater::make('rules')
                            ->label(RivoLang::label('Filterregeln', 'Filter Rules'))
                            ->defaultItems(0)
                            ->addActionLabel(RivoLang::label('Regel hinzufügen', 'Add Rule'))
                            ->columns(2)
                            ->schema([
                                Select::make('field')
                                    ->label(RivoLang::label('Feld', 'Field'))
                                    ->options([
                                        'From' => RivoLang::label('Absender (From)', 'Sender (From)'),
                                        'Subject' => RivoLang::label('Betreff (Subject)', 'Subject'),
                                        'To' => RivoLang::label('Empfänger (To)', 'Recipient (To)'),
                                    ])
                                    ->default('Subject')
                                    ->required(),
                                TextInput::make('contains')
                                    ->label(RivoLang::label('Enthält Text', 'Contains Text'))
                                    ->placeholder('Rechnung, Newsletter, ...')
                                    ->required(),
                                Select::make('action')
                                    ->label(RivoLang::label('Aktion', 'Action'))
                                    ->options([
                                        'fileinto' => RivoLang::label('In Ordner verschieben', 'Move to Folder'),
                                        'redirect' => RivoLang::label('Weiterleiten an E-Mail', 'Forward to Email'),
                                        'discard' => RivoLang::label('Sofort verwerfen', 'Discard'),
                                    ])
                                    ->default('fileinto')
                                    ->required(),
                                TextInput::make('target')
                                    ->label(RivoLang::label('Ziel (Ordner / E-Mail)', 'Target (Folder / Email)'))
                                    ->placeholder('INBOX.Rechnungen oder user@example.com'),
                            ]),
                    ])
                    ->action(function (MailUser $record, array $data): void {
                        $sieve = $this->compileSieveRules((array) ($data['rules'] ?? []));
                        $record->update(['custom_mailfilter' => $sieve]);
                        Notification::make()
                            ->title(RivoLang::label('Sieve-Filter gespeichert', 'Sieve filters saved'))
                            ->success()
                            ->send();
                    }),
                Action::make('app_passwords')
                    ->icon(Heroicon::OutlinedKey)
                    ->iconButton()
                    ->color('info')
                    ->tooltip(RivoLang::label('App-Passwörter verwalten', 'Manage App Passwords'))
                    ->modalHeading(fn (MailUser $record): string => RivoLang::label("App-Passwörter — {$record->email}", "App Passwords — {$record->email}"))
                    ->modalSubmitActionLabel(RivoLang::label('Speichern / Generieren', 'Save / Generate'))
                    ->form(function (MailUser $record): array {
                        $existingOptions = [];
                        if (Schema::hasTable('rivo_mail_app_passwords')) {
                            $rows = MailAppPassword::withoutGlobalScopes()
                                ->where('mailuser_id', (int) $record->mailuser_id)
                                ->where('active', 'y')
                                ->orderByDesc('id')
                                ->get(['id', 'label', 'scopes', 'created_at']);
                            foreach ($rows as $row) {
                                $existingOptions[(string) $row->id] = "{$row->label} ({$row->scopes}) — erstellt: {$row->created_at}";
                            }
                        }

                        $fields = [
                            TextInput::make('new_label')
                                ->label(RivoLang::label('Neues App-Passwort erstellen (Geräte-Name)', 'Create New App Password (Device Name)'))
                                ->placeholder('iPhone Mail, Desktop-Client, Backup-Script')
                                ->maxLength(128),
                        ];

                        if (! empty($existingOptions)) {
                            $fields[] = CheckboxList::make('revoke_ids')
                                ->label(RivoLang::label('Aktive App-Passwörter zum Widerrufen markieren', 'Select Active App Passwords to Revoke'))
                                ->options($existingOptions);
                        } else {
                            $fields[] = Placeholder::make('no_keys')
                                ->label(RivoLang::label('Aktive App-Passwörter', 'Active App Passwords'))
                                ->content(new HtmlString('<span class="text-xs text-gray-500">Noch keine App-Passwörter erstellt.</span>'));
                        }

                        return $fields;
                    })
                    ->action(function (MailUser $record, array $data): void {
                        if (! Schema::hasTable('rivo_mail_app_passwords')) {
                            return;
                        }

                        $revoked = 0;
                        $revokeIds = array_map('intval', (array) ($data['revoke_ids'] ?? []));
                        if (! empty($revokeIds)) {
                            $revoked = MailAppPassword::withoutGlobalScopes()
                                ->where('mailuser_id', (int) $record->mailuser_id)
                                ->whereIn('id', $revokeIds)
                                ->update(['active' => 'n']);
                        }

                        $newLabel = trim((string) ($data['new_label'] ?? ''));
                        if ($newLabel !== '') {
                            $plain = implode('-', str_split(bin2hex(random_bytes(10)), 4));
                            MailAppPassword::query()->create([
                                'sys_userid' => (int) (auth()->id() ?? 1),
                                'sys_groupid' => (int) ($record->sys_groupid ?: 1),
                                'mailuser_id' => (int) $record->mailuser_id,
                                'label' => $newLabel,
                                'password_hash' => Hash::make($plain),
                                'scopes' => 'imap,smtp',
                                'active' => 'y',
                                'created_at' => now(),
                            ]);
                            Notification::make()
                                ->title(RivoLang::label('App-Passwort erstellt (nur einmal sichtbar!)', 'App Password created (shown once!)'))
                                ->body("Gerät: {$newLabel} · Passwort: {$plain}" . ($revoked > 0 ? " · {$revoked} alte(s) widerrufen" : ''))
                                ->persistent()
                                ->success()
                                ->send();

                            return;
                        }

                        if ($revoked > 0) {
                            Notification::make()
                                ->title(RivoLang::label("{$revoked} App-Passwort/Passwörter widerrufen", "{$revoked} App Password(s) revoked"))
                                ->warning()
                                ->send();
                        }
                    }),
                Action::make('imap_import')
                    ->icon(Heroicon::OutlinedCloudArrowDown)
                    ->iconButton()
                    ->color('gray')
                    ->tooltip(RivoLang::label('Postfach importieren (IMAP-Umzug)', 'Import Mailbox (IMAP Migration)'))
                    ->modalHeading(fn (MailUser $record): string => RivoLang::label("IMAP-Import nach {$record->email}", "IMAP Import into {$record->email}"))
                    ->modalSubmitActionLabel(RivoLang::label('Import starten', 'Start Import'))
                    ->form([
                        TextInput::make('source_host')
                            ->label(RivoLang::label('Quell-IMAP-Server', 'Source IMAP Host'))
                            ->placeholder('imap.alter-anbieter.de')
                            ->required(),
                        TextInput::make('source_port')
                            ->label('Port')
                            ->numeric()
                            ->default(993)
                            ->required(),
                        Toggle::make('source_tls')
                            ->label('SSL / TLS (empfohlen)')
                            ->default(true),
                        TextInput::make('source_user')
                            ->label(RivoLang::label('Quell-Benutzername / E-Mail', 'Source Username / Email'))
                            ->required(),
                        TextInput::make('source_password')
                            ->label(RivoLang::label('Quell-Passwort', 'Source Password'))
                            ->password()
                            ->revealable()
                            ->extraInputAttributes(['autocomplete' => 'new-password'])
                            ->required(),
                    ])
                    ->action(function (MailUser $record, array $data): void {
                        if (Schema::hasTable('sys_datalog')) {
                            app(DatalogService::class)->record(
                                table: 'rivo_mail_imap_sync',
                                action: 'i',
                                primaryField: 'mailuser_id',
                                primaryId: (int) $record->mailuser_id,
                                oldRecord: [],
                                newRecord: [
                                    'server_id' => (int) ($record->server_id ?: 1),
                                    'operation' => 'imap_sync',
                                    'target_email' => (string) $record->email,
                                    'source_host' => trim((string) $data['source_host']),
                                    'source_port' => (int) ($data['source_port'] ?? 993),
                                    'source_tls' => ! empty($data['source_tls']),
                                    'source_user' => trim((string) $data['source_user']),
                                    'source_password_enc' => Crypt::encryptString((string) $data['source_password']),
                                ],
                                serverId: (int) ($record->server_id ?: 1),
                            );
                        }
                        Notification::make()
                            ->title(RivoLang::label('IMAP-Import in Warteschlange eingereiht', 'IMAP import queued'))
                            ->body("rivocpd synchronisiert alle Ordner von {$data['source_host']} in {$record->email}.")
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->iconButton()
                    ->tooltip(RivoLang::label('Bearbeiten', 'Edit'))
                    ->form($this->mailboxFormSchema($domain, isCreate: false))
                    ->mutateRecordDataUsing(function (array $data, MailUser $record): array {
                        $data['local_part'] = explode('@', (string) $record->email)[0] ?? '';
                        $data['quota_mb'] = (int) $record->quota > 0 ? (int) round(((int) $record->quota) / 1048576) : 0;
                        $data['is_active'] = ($record->postfix ?? 'y') === 'y';
                        $data['autoresponder'] = ($record->autoresponder ?? 'n') === 'y';
                        $data['cc'] = (string) ($record->cc ?? '');
                        $data['sender_cc'] = (string) ($record->sender_cc ?? '');

                        return $data;
                    })
                    ->mutateFormDataUsing(function (array $data): array {
                        $quotaMb = (int) ($data['quota_mb'] ?? 0);
                        $update = [
                            'name' => (string) ($data['name'] ?? ''),
                            'quota' => $quotaMb > 0 ? ($quotaMb * 1048576) : 0,
                            'cc' => trim((string) ($data['cc'] ?? '')),
                            'sender_cc' => trim((string) ($data['sender_cc'] ?? '')),
                            'postfix' => ! empty($data['is_active']) ? 'y' : 'n',
                            'access' => ! empty($data['is_active']) ? 'y' : 'n',
                            'autoresponder' => ! empty($data['autoresponder']) ? 'y' : 'n',
                        ];
                        $plain = trim((string) ($data['password_plain'] ?? ''));
                        if ($plain !== '') {
                            $update['password'] = Hash::make($plain);
                        }

                        return $update;
                    }),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip(RivoLang::label('Löschen', 'Delete')),
            ])
            ->emptyStateHeading(RivoLang::label('Noch keine Postfächer', 'No mailboxes yet'))
            ->emptyStateDescription(RivoLang::label("Legen Sie oben das erste Postfach für @{$domain} an.", "Create the first mailbox for @{$domain} above."));
    }

    /**
     * @return array<int, mixed>
     */
    private function mailboxFormSchema(string $domain, bool $isCreate): array
    {
        return [
            TextInput::make('local_part')
                ->label(RivoLang::label('E-Mail-Adresse', 'Email Address'))
                ->suffix('@' . $domain)
                ->placeholder('info')
                ->disabled(! $isCreate)
                ->required($isCreate),
            TextInput::make('name')
                ->label(RivoLang::label('Anzeigename', 'Display Name'))
                ->placeholder('Max Mustermann'),
            TextInput::make('password_plain')
                ->label($isCreate ? RivoLang::label('Passwort', 'Password') : RivoLang::label('Neues Passwort (optional)', 'New Password (optional)'))
                ->password()
                ->revealable()
                ->extraInputAttributes(['autocomplete' => 'new-password'])
                ->required($isCreate),
            TextInput::make('quota_mb')
                ->label(RivoLang::label('Speicher-Quota (MB, 0 = unbegrenzt)', 'Quota (MB, 0 = unlimited)'))
                ->numeric()
                ->default(0),
            TextInput::make('cc')
                ->label(RivoLang::label('Eingangs-Kopie / Archiv-BCC (optional)', 'Incoming Copy / Archive BCC (optional)'))
                ->placeholder('archiv@' . $domain)
                ->email(),
            TextInput::make('sender_cc')
                ->label(RivoLang::label('Ausgangs-Kopie / Archiv-BCC (optional)', 'Outgoing Copy / Archive BCC (optional)'))
                ->placeholder('archiv@' . $domain)
                ->email(),
            Toggle::make('is_active')
                ->label(RivoLang::label('Postfach aktiv', 'Mailbox active'))
                ->default(true),
            Toggle::make('autoresponder')
                ->label(RivoLang::label('Abwesenheitsnotiz (Autoresponder)', 'Autoresponder'))
                ->default(false),
        ];
    }

    private function readMaildirUsedBytes(string $maildir): int
    {
        $path = rtrim($maildir, '/') . '/Maildir/maildirsize';
        if (! is_file($path) || ! is_readable($path)) {
            $path = rtrim($maildir, '/') . '/maildirsize';
        }
        if (! is_file($path) || ! is_readable($path)) {
            return 0;
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines) || count($lines) < 2) {
            return 0;
        }

        $total = 0;
        foreach (array_slice($lines, 1) as $line) {
            if (preg_match('/^\s*(-?\d+)\s+/', $line, $m)) {
                $total += (int) $m[1];
            }
        }

        return max(0, $total);
    }

    private function resolveWebmailUrl(MailUser $record): string
    {
        $base = rtrim((string) config('app.url', ''), '/');
        $email = urlencode((string) $record->email);

        return ($base !== '' ? $base : '') . '/webmail/?_user=' . $email;
    }

    /**
     * @return array<int, array{field: string, contains: string, action: string, target: string}>
     */
    private function parseSieveRules(string $sieve): array
    {
        $rules = [];
        if (preg_match_all('/# RIVOCP_RULE:(From|Subject|To)\|([^|\n]*)\|(fileinto|redirect|discard)\|([^\n]*)/', $sieve, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $rules[] = [
                    'field' => $m[1],
                    'contains' => trim($m[2]),
                    'action' => $m[3],
                    'target' => trim($m[4]),
                ];
            }
        }

        return $rules;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rules
     */
    private function compileSieveRules(array $rules): string
    {
        if (empty($rules)) {
            return '';
        }

        $lines = ['require ["fileinto"];'];
        foreach ($rules as $r) {
            $field = in_array($r['field'] ?? '', ['From', 'Subject', 'To'], true) ? $r['field'] : 'Subject';
            $contains = str_replace(['\\', '"', "\r", "\n"], ['', '', '', ''], (string) ($r['contains'] ?? ''));
            $action = in_array($r['action'] ?? '', ['fileinto', 'redirect', 'discard'], true) ? $r['action'] : 'fileinto';
            $target = str_replace(['\\', '"', "\r", "\n"], ['', '', '', ''], trim((string) ($r['target'] ?? '')));

            if ($contains === '') {
                continue;
            }

            $lines[] = "# RIVOCP_RULE:{$field}|{$contains}|{$action}|{$target}";
            $actionCode = match ($action) {
                'redirect' => $target !== '' ? "redirect \"{$target}\"; stop;" : 'keep;',
                'discard' => 'discard; stop;',
                default => $target !== '' ? "fileinto \"{$target}\"; stop;" : 'keep;',
            };
            $lines[] = "if header :contains \"{$field}\" \"{$contains}\" { {$actionCode} }";
        }

        return implode("\n", $lines);
    }

    public function render()
    {
        return view('livewire.mail-domain-mailboxes-manager');
    }
}
