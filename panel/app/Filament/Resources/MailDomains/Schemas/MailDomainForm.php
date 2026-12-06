<?php

namespace App\Filament\Resources\MailDomains\Schemas;

use App\Models\MailDomain;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use RivoCP\Mail\Services\AutoMailDnsProvisioner;

class MailDomainForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(RivoLang::label('E-Mail-Domain & DKIM', 'Mail Domain & DKIM'))
                ->columns(2)
                ->schema([
                    Select::make('server_id')
                        ->label('Mail Server')
                        ->options(fn () => app(\App\Services\ModuleRegistry::class)->serverOptionsForModule('mail'))
                        ->default(1)
                        ->required(),
                    TextInput::make('domain')->label('Mail Domain')->required()->maxLength(255),
                    Select::make('dkim')->label('DKIM Signing (Rspamd)')->options(['y' => 'Enabled', 'n' => 'Disabled'])->default('y'),
                    TextInput::make('dkim_selector')->label('DKIM Selector')->default('default')->maxLength(63),
                    Select::make('dkim_key_bits')
                        ->label(RivoLang::label('DKIM Schlüssellänge', 'DKIM Key Size'))
                        ->options([
                            1024 => RivoLang::label('1024 Bit (Legacy-DNS)', '1024-bit (Legacy DNS)'),
                            2048 => RivoLang::label('2048 Bit (Empfohlen / Standard)', '2048-bit (Recommended / Default)'),
                            4096 => RivoLang::label('4096 Bit (Maximale Sicherheit)', '4096-bit (Maximum Security)'),
                        ])
                        ->default(2048)
                        ->formatStateUsing(fn ($state): int => (int) ($state ?: 2048))
                        ->live()
                        ->dehydrated(true),
                    Select::make('active')->label('Active')->options(['y' => 'Yes', 'n' => 'No'])->default('y'),
                    Textarea::make('dkim_public')
                        ->label('DKIM Public Key')
                        ->rows(5)
                        ->extraInputAttributes(['class' => 'font-mono text-xs'])
                        ->helperText(RivoLang::label(
                            'Wird beim Erstellen automatisch in der gewählten Schlüssellänge generiert. Falls leer oder zur Rotation auf „DKIM-Schlüssel generieren“ klicken.',
                            'Automatically generated with the chosen key size on create. If empty or to rotate, click "Generate DKIM Key".'
                        ))
                        ->hintAction(
                            Action::make('generate_dkim_key')
                                ->label(RivoLang::label('DKIM-Schlüssel generieren', 'Generate DKIM Key'))
                                ->icon(Heroicon::OutlinedKey)
                                ->visible(fn (?MailDomain $record): bool => $record !== null)
                                ->action(function (?MailDomain $record, Get $get, Set $set): void {
                                    if (! $record instanceof MailDomain) {
                                        return;
                                    }

                                    $bits = (int) ($get('dkim_key_bits') ?: 2048);
                                    $record->dkim_private = '';
                                    $record->dkim_public = '';
                                    $res = app(AutoMailDnsProvisioner::class)->ensureDkimKeypair($record, $bits);
                                    $record->refresh();

                                    $set('dkim', 'y');
                                    $set('dkim_selector', $record->dkim_selector ?: 'default');
                                    $set('dkim_public', (string) $record->dkim_public);

                                    Notification::make()
                                        ->title(RivoLang::label("{$res['bits']}-Bit DKIM-Schlüssel generiert", "{$res['bits']}-bit DKIM Key Generated"))
                                        ->body("Selector: {$res['selector']}._domainkey.{$record->domain}")
                                        ->success()
                                        ->send();
                                })
                        )
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
