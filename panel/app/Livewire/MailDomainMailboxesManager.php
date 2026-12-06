<?php

namespace App\Livewire;

use App\Models\MailDomain;
use App\Models\MailUser;
use App\Support\RivoLang;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
use Livewire\Component;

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
