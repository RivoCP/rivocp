<?php

namespace App\Filament\Resources\MailDomains\Schemas;

use App\Models\MailDomain;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;

class MailDomainForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('server_id')
                ->label('Mail Server')
                ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail'))
                ->default(1)
                ->required(),
            TextInput::make('domain')->label('Mail Domain')->required()->maxLength(255),
            Select::make('dkim')->label('DKIM Signing (Rspamd)')->options(['y' => 'Enabled', 'n' => 'Disabled'])->default('y'),
            TextInput::make('dkim_selector')->label('DKIM Selector')->default('default')->maxLength(63),
            Textarea::make('dkim_public')
                ->label('DKIM Public Key')
                ->rows(5)
                ->extraInputAttributes(['class' => 'font-mono text-xs'])
                ->helperText(RivoLang::label(
                    'Wird beim Erstellen automatisch als 2048-Bit RSA-Schlüssel generiert. Falls leer, über „DKIM-Schlüssel generieren“ erzeugen.',
                    'Automatically generated as a 2048-bit RSA keypair on create. If empty, click "Generate DKIM Key" to create one.'
                ))
                ->hintAction(
                    Action::make('generate_dkim_key')
                        ->label(RivoLang::label('DKIM-Schlüssel generieren', 'Generate DKIM Key'))
                        ->icon(Heroicon::OutlinedKey)
                        ->visible(fn (?MailDomain $record): bool => $record !== null)
                        ->action(function (?MailDomain $record, Set $set): void {
                            if (! $record instanceof MailDomain) {
                                return;
                            }

                            $record->dkim_private = '';
                            $record->dkim_public = '';
                            $res = app(AutoMailDnsProvisioner::class)->ensureDkimKeypair($record);
                            $record->refresh();

                            $set('dkim', 'y');
                            $set('dkim_selector', $record->dkim_selector ?: 'default');
                            $set('dkim_public', (string) $record->dkim_public);

                            Notification::make()
                                ->title(RivoLang::label('2048-Bit DKIM-Schlüssel generiert', '2048-bit DKIM Key Generated'))
                                ->body("Selector: {$res['selector']}._domainkey.{$record->domain}")
                                ->success()
                                ->send();
                        })
                )
                ->columnSpanFull(),
            Select::make('active')->label('Active')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
        ]);
    }
}
