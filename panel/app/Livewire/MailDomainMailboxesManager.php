<?php

namespace App\Livewire;

use App\Models\MailDomain;
use App\Models\MailUser;
use App\Models\Server;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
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
                    ->formatStateUsing(fn ($state): string => (int) $state <= 0
                        ? RivoLang::label('Unbegrenzt', 'Unlimited')
                        : round(((int) $state) / 1048576) . ' MB')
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
                                    . '<p class="text-xs text-gray-500">Thunderbird &amp; Outlook erkennen diese Einstellungen automatisch über <code>/.well-known/autoconfig/mail/config-v1.1.xml</code> und <code>/autodiscover/autodiscover.xml</code>.</p>'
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
                            'postfix' => ! empty($data['is_active']) ? 'y' : 'n',
                            'access' => ! empty($data['is_active']) ? 'y' : 'n',
                            'autoresponder' => ! empty($data['autoresponder']) ? 'y' : 'n',
                            'autoresponder_subject' => (string) ($data['autoresponder_subject'] ?? 'Out of office reply'),
                        ];
                    }),
            ])
            ->recordActions([
                Action::make('app_passwords')
                    ->icon(Heroicon::OutlinedKey)
                    ->iconButton()
                    ->color('info')
                    ->tooltip(RivoLang::label('App-Passwort erstellen', 'Create App Password'))
                    ->modalHeading(fn (MailUser $record): string => RivoLang::label("App-Passwort für {$record->email}", "App Password for {$record->email}"))
                    ->modalSubmitActionLabel(RivoLang::label('Neues App-Passwort generieren', 'Generate App Password'))
                    ->form([
                        TextInput::make('label')
                            ->label(RivoLang::label('Gerät / App-Bezeichnung', 'Device / App Label'))
                            ->placeholder('iPhone Mail, Thunderbird, Backup-Script')
                            ->required()
                            ->maxLength(128),
                        Placeholder::make('existing_keys')
                            ->label(RivoLang::label('Aktive App-Passwörter', 'Active App Passwords'))
                            ->content(function (MailUser $record): HtmlString {
                                if (! Schema::hasTable('rivo_mail_app_passwords')) {
                                    return new HtmlString('<span class="text-xs text-gray-500">—</span>');
                                }
                                $keys = MailAppPassword::withoutGlobalScopes()
                                    ->where('mailuser_id', (int) $record->mailuser_id)
                                    ->where('active', 'y')
                                    ->get(['label', 'scopes', 'created_at']);
                                if ($keys->isEmpty()) {
                                    return new HtmlString('<span class="text-xs text-gray-500">Noch keine App-Passwörter erstellt.</span>');
                                }
                                $html = '<ul class="space-y-1 text-xs">';
                                foreach ($keys as $k) {
                                    $html .= '<li>• <strong>' . e((string) $k->label) . '</strong> (' . e((string) ($k->scopes ?: 'imap,smtp')) . ')</li>';
                                }
                                $html .= '</ul>';

                                return new HtmlString($html);
                            }),
                    ])
                    ->action(function (MailUser $record, array $data): void {
                        $plain = implode('-', str_split(bin2hex(random_bytes(10)), 4));
                        if (Schema::hasTable('rivo_mail_app_passwords')) {
                            MailAppPassword::query()->create([
                                'sys_userid' => (int) (auth()->id() ?? 1),
                                'sys_groupid' => (int) ($record->sys_groupid ?: 1),
                                'mailuser_id' => (int) $record->mailuser_id,
                                'label' => (string) $data['label'],
                                'password_hash' => Hash::make($plain),
                                'scopes' => 'imap,smtp',
                                'active' => 'y',
                                'created_at' => now(),
                            ]);
                        }
                        Notification::make()
                            ->title(RivoLang::label('App-Passwort erstellt (nur einmal sichtbar!)', 'App Password created (shown once!)'))
                            ->body("Gerät: {$data['label']} · Passwort: {$plain}")
                            ->persistent()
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

                        return $data;
                    })
                    ->mutateFormDataUsing(function (array $data) use ($domain): array {
                        $quotaMb = (int) ($data['quota_mb'] ?? 0);
                        $update = [
                            'name' => (string) ($data['name'] ?? ''),
                            'quota' => $quotaMb > 0 ? ($quotaMb * 1048576) : 0,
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
            Toggle::make('is_active')
                ->label(RivoLang::label('Postfach aktiv', 'Mailbox active'))
                ->default(true),
            Toggle::make('autoresponder')
                ->label(RivoLang::label('Abwesenheitsnotiz (Autoresponder)', 'Autoresponder'))
                ->default(false),
        ];
    }

    public function render()
    {
        return view('livewire.mail-domain-mailboxes-manager');
    }
}
